# BGAStudioWork

Knowledge base and tooling for developing Board Game Arena games on BGA Studio. See `README.md`
and `docs/README.md` for the map. For any BGA task, follow `.claude/skills/bga-studio/SKILL.md`.

## Layout

- `docs/` guides (01 to 08) and `docs/reference/` (lookup). `docs/reference/api-signatures.md`
  is generated from the framework stubs and wins when prose disagrees.
- `tutorials/<project>/` Studio projects; the folder name is the Studio project name.
- `tools/bga_sync.py` deploys; `tools/make_sprite.py` builds images.
- No credentials are kept in this repo. `references/` stays git-ignored as a safe place for
  private material such as the BGA welcome email; never commit it or quote its contents.

## Commands

```
python tools/bga_sync.py push tutorials/<project> [--dry-run]
python tools/bga_sync.py helpers tutorials/<project>
python tools/make_sprite.py check tutorials/<project>/img
```

There is no local runtime or build: the games run on Studio. Local checks, per tutorial project:

```
php -l modules/php/<file>.php      # syntax check before a push
php vendor/bin/phpunit             # PHP rule tests (after `composer install`)
npm run test:frontend              # client tests (after `npm install`)
```

If `php` is not on the PATH in an old terminal, see `docs/02-setup.md` for where it lives.

## Rules for changes

- Deploying to Studio and creating, playing and stopping test tables is allowed. Do not request
  alpha status, build a production version, or touch boardgamearena.com without explicit instruction.
- Commits and pushes go to this repository only.
- When a doc states something as tested, it was tested on Studio. Keep that distinction: mark
  anything taken only from documentation as such.
- When the framework changes, refresh the stubs (`helpers`), update `api-signatures.md` first, then
  the guides.
- Player data in the tutorials is keyed by player number (`setUseNo(true)`), not player id.
