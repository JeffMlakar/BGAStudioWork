# BGAStudioWork

How to develop board games for [Board Game Arena](https://boardgamearena.com) on BGA Studio:
guides, a full reference, deploy and art tools, and two tutorial games that were built, deployed
and played on Studio.

It exists so that a separate repository for an original game can point here for everything about
building and deploying on BGA.

## Start here

- **[docs/README.md](docs/README.md)**: index of all guides and reference files.
- New to BGA Studio: read guides 1 to 5 in order.
- Starting a real game: [docs/08-new-game-playbook.md](docs/08-new-game-playbook.md).

## Contents

| Path | What |
|---|---|
| `docs/` | Eight guides: overview, setup, Studio workflow, testing, architecture, tutorial notes, art, new-game playbook |
| `docs/reference/` | Fifteen reference files covering the framework, libraries, guidelines, translation, debugging, release |
| `docs/templates/` | A `CLAUDE.md` template for a game repository |
| `tutorials/reversijeffmlakar/` | BGA's Reversi tutorial, complete and corrected |
| `tutorials/heartsjeffmlakar/` | BGA's Hearts tutorial, complete, with an information leak in the original fixed |
| `tools/bga_sync.py` | Deploy a project to Studio over SFTP with an SSH key |
| `tools/make_sprite.py` | Sprite sheets, WebP conversion, placeholder art, image checks |
| `.claude/skills/bga-studio/` | A Claude Code skill tying the above together |
| `references/` | Local only, git-ignored: the BGA welcome email and notes. Contains credentials |

## Quick commands

```
python tools/bga_sync.py push tutorials/heartsjeffmlakar     # deploy
python tools/bga_sync.py helpers tutorials/heartsjeffmlakar  # refresh framework stubs
python tools/make_sprite.py check tutorials/heartsjeffmlakar/img
```

One-time setup (SSH key and host alias): [docs/02-setup.md](docs/02-setup.md).

## Using this from a game repository

1. Copy [docs/templates/game-repo-CLAUDE.md](docs/templates/game-repo-CLAUDE.md) to the game
   repository as `CLAUDE.md`. It tells an AI agent where this knowledge base is.
2. Optionally make the skill available everywhere by copying it to your user skills folder:
   ```powershell
   Copy-Item -Recurse .claude\skills\bga-studio $env:USERPROFILE\.claude\skills\bga-studio
   ```
3. Call the tools by full path, for example
   `python C:\GitHubPersonal\BGAStudioWork\tools\bga_sync.py push .`

## Status

Written December 2026. Both tutorial games were played on Studio with several test accounts,
including forged-action and hidden-information checks. Nothing here has been submitted to BGA for
alpha or release, and the release steps are documented from BGA's documentation only.

The tutorial projects contain BGA framework boilerplate and tutorial assets under BGA's terms
(`LICENCE_BGA` in each project).
