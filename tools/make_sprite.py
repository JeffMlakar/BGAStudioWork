#!/usr/bin/env python3
"""Build BGA-ready image assets with Pillow (pip install Pillow).

BGA wants few, small image files: WebP, at most 4096 x 4096 px, combined into
CSS sprite sheets, no spaces or parentheses in file names (see docs/07-art-pipeline.md).

Commands:

    # Pack every image of a folder (sorted by file name) into one grid sprite sheet.
    python tools/make_sprite.py pack <src_dir> <out.webp> --cols 10 [--cell 200x300] [--quality 80]

    # Draw labelled placeholder pieces, so a game is playable before the real art exists.
    python tools/make_sprite.py placeholders <out_dir> --size 200x300 --labels "Wood,Stone,Gold" [--radius 16]

    # Convert / shrink one image (board, background) to WebP.
    python tools/make_sprite.py convert <src> <out.webp> [--max 2048] [--quality 80]

    # Print size and weight of images, and flag anything BGA would reject.
    python tools/make_sprite.py check <dir_or_file> [...]

`pack` prints the CSS needed to show frame N of the sheet.
"""
from __future__ import annotations

import argparse
import colorsys
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

EXTS = {".png", ".jpg", ".jpeg", ".webp", ".bmp", ".gif", ".tif", ".tiff"}
MAX_SIDE = 4096          # hard BGA limit (mobile texture size)
WARN_BYTES = 2_000_000   # BGA recommendation per file


def parse_size(text: str) -> tuple[int, int]:
    """Turn '200x300' into (200, 300)."""
    w, h = text.lower().split("x")
    return int(w), int(h)


def images_in(folder: Path) -> list[Path]:
    """Image files of a folder, sorted by name so frame order is stable."""
    return sorted(p for p in folder.iterdir() if p.suffix.lower() in EXTS)


def bad_name(path: Path) -> bool:
    """BGA deployment breaks on spaces and parentheses in file names."""
    return any(c in path.name for c in " ()")


def cmd_pack(a: argparse.Namespace) -> int:
    """Pack same-sized frames into a grid, row by row."""
    files = images_in(Path(a.src))
    if not files:
        print(f"No images in {a.src}", file=sys.stderr)
        return 1
    frames = [Image.open(f).convert("RGBA") for f in files]
    cw, ch = parse_size(a.cell) if a.cell else frames[0].size
    cols = a.cols
    rows = -(-len(frames) // cols)
    if cw * cols > MAX_SIDE or ch * rows > MAX_SIDE:
        print(f"Sheet would be {cw * cols}x{ch * rows}; BGA allows at most {MAX_SIDE}px per side. "
              f"Use a smaller --cell or more/fewer --cols.", file=sys.stderr)
        return 1
    sheet = Image.new("RGBA", (cw * cols, ch * rows), (0, 0, 0, 0))
    for i, frame in enumerate(frames):
        if frame.size != (cw, ch):
            frame = frame.resize((cw, ch), Image.LANCZOS)
        sheet.paste(frame, ((i % cols) * cw, (i // cols) * ch))
    out = Path(a.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    sheet.save(out, "WEBP", quality=a.quality, method=6)
    print(f"{out}: {len(frames)} frames, {cols} cols x {rows} rows, cell {cw}x{ch}, "
          f"{out.stat().st_size / 1024:.0f} KB")
    for i, f in enumerate(files):
        print(f"  frame {i:3d}  col {i % cols:2d} row {i // cols:2d}  {f.name}")
    print("\nCSS (set --col / --row on each element, sizes can be scaled freely):\n")
    print(f".piece {{\n  width: {cw}px; aspect-ratio: {cw} / {ch};\n"
          f"  background-image: url('img/{out.name}');\n"
          f"  background-size: {cols * 100}% {rows * 100}%;\n"
          f"  background-position: calc(var(--col) * 100% / {max(cols - 1, 1)}) "
          f"calc(var(--row) * 100% / {max(rows - 1, 1)});\n}}")
    return 0


def cmd_placeholders(a: argparse.Namespace) -> int:
    """Draw one rounded, coloured, labelled PNG per label."""
    w, h = parse_size(a.size)
    labels = [s.strip() for s in a.labels.split(",") if s.strip()]
    out = Path(a.out)
    out.mkdir(parents=True, exist_ok=True)
    try:
        font = ImageFont.truetype("arial.ttf", max(12, w // 8))
    except OSError:
        font = ImageFont.load_default()
    for i, label in enumerate(labels):
        r, g, b = colorsys.hls_to_rgb(i / max(len(labels), 1), 0.82, 0.55)
        img = Image.new("RGBA", (w, h), (0, 0, 0, 0))
        d = ImageDraw.Draw(img)
        d.rounded_rectangle((2, 2, w - 3, h - 3), radius=a.radius,
                            fill=(int(r * 255), int(g * 255), int(b * 255), 255),
                            outline=(40, 40, 40, 255), width=3)
        box = d.textbbox((0, 0), label, font=font)
        d.text(((w - box[2] + box[0]) / 2, (h - box[3] + box[1]) / 2 - box[1]), label,
               fill=(20, 20, 20, 255), font=font)
        name = f"{i:02d}_{''.join(c if c.isalnum() else '_' for c in label.lower())}.png"
        img.save(out / name)
        print(out / name)
    return 0


def cmd_convert(a: argparse.Namespace) -> int:
    """Shrink one image to fit --max and save it as WebP."""
    img = Image.open(a.src)
    img = img.convert("RGBA" if "A" in img.getbands() or img.mode == "P" else "RGB")
    if max(img.size) > a.max:
        img.thumbnail((a.max, a.max), Image.LANCZOS)
    out = Path(a.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    img.save(out, "WEBP", quality=a.quality, method=6)
    print(f"{out}: {img.size[0]}x{img.size[1]}, {out.stat().st_size / 1024:.0f} KB")
    return 0


def cmd_check(a: argparse.Namespace) -> int:
    """Report size and weight, and flag what BGA rejects or discourages."""
    problems = 0
    for target in a.paths:
        p = Path(target)
        files = [f for f in p.rglob("*") if f.suffix.lower() in EXTS | {".svg"}] if p.is_dir() else [p]
        for f in sorted(files):
            notes = []
            if bad_name(f):
                notes.append("NAME has space/parenthesis (deploy breaks)")
            size = ""
            if f.suffix.lower() != ".svg":
                with Image.open(f) as img:
                    size = f"{img.size[0]}x{img.size[1]}"
                    if max(img.size) > MAX_SIDE:
                        notes.append(f"LARGER than {MAX_SIDE}px (fails on mobile)")
                if f.suffix.lower() not in {".webp"}:
                    notes.append("not WebP (allowed, WebP preferred)")
            weight = f.stat().st_size
            if weight > WARN_BYTES:
                notes.append("over 2 MB (recommended maximum)")
            problems += sum(1 for n in notes if n[0].isupper())
            print(f"{f}  {size}  {weight / 1024:.0f} KB  {'; '.join(notes)}")
    return 1 if problems else 0


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    p = sub.add_parser("pack"); p.add_argument("src"); p.add_argument("out")
    p.add_argument("--cols", type=int, required=True); p.add_argument("--cell"); p.add_argument("--quality", type=int, default=80)
    p.set_defaults(fn=cmd_pack)
    p = sub.add_parser("placeholders"); p.add_argument("out"); p.add_argument("--size", required=True)
    p.add_argument("--labels", required=True); p.add_argument("--radius", type=int, default=16)
    p.set_defaults(fn=cmd_placeholders)
    p = sub.add_parser("convert"); p.add_argument("src"); p.add_argument("out")
    p.add_argument("--max", type=int, default=2048); p.add_argument("--quality", type=int, default=80)
    p.set_defaults(fn=cmd_convert)
    p = sub.add_parser("check"); p.add_argument("paths", nargs="+")
    p.set_defaults(fn=cmd_check)
    a = ap.parse_args()
    return a.fn(a)


if __name__ == "__main__":
    sys.exit(main())
