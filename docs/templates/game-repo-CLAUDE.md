# <Game name> for Board Game Arena

Copy this file to the root of the game's repository as `CLAUDE.md` and fill in the brackets.

## What this is

A Board Game Arena implementation of <game name>, designed by <designer>. Studio project name:
`<projectname>` (numeric game id for the lobby URL: <id>).

## Knowledge base

How to develop, deploy and test for BGA Studio is documented in the BGAStudioWork repository
(`C:\GitHubPersonal\BGAStudioWork`, https://github.com/JeffMlakar/BGAStudioWork). Before
working, read `docs/README.md` there and follow its `.claude/skills/bga-studio/SKILL.md`.
That repository is reference material: do not modify it from here.

## Rules

- `RULES.md` is the complete rules text and the source of truth for game behaviour.
- `RULES-ANALYSIS.md` records open questions and rulings. Never guess a rule: add a question and ask.
- Scope implemented now: <base game / variants>. Deferred: <expansions, solo mode ...>.

## Conventions

- Frontend language: JavaScript (no build step) | TypeScript (`npm run build`).
- Player identifiers in game data: player numbers (`setUseNo(true)`), ids only at framework calls that need them.
- One PHP state class per state in `modules/php/States/`; client state class with the same name.
- Every action validates on the server from fresh data. Every player state has a working `zombie`.
- Hidden information goes only to its owner (`_private`, filtered `getAllDatas`).
- Signatures come from `_ide_helper.php` and `bga-framework.d.ts`, not from memory.

## Commands

```
python C:\GitHubPersonal\BGAStudioWork\tools\bga_sync.py push .        # deploy to Studio
python C:\GitHubPersonal\BGAStudioWork\tools\bga_sync.py helpers .     # refresh framework stubs
python C:\GitHubPersonal\BGAStudioWork\tools\make_sprite.py check img  # verify images
```

## Boundaries

- Deploying to Studio and creating, playing and stopping test tables is allowed.
- Do not request alpha status, create a production build, or change anything on boardgamearena.com
  without an explicit instruction.
- Never commit passwords, the BGA welcome email, SSH keys, or source art that is not cleared for
  publication.
