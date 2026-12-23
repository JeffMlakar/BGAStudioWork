# 8. Playbook: building an original game for BGA

A step-by-step plan for taking a game you designed from rules to a tested Studio project, and what
stands between that and real BGA players. Steps 1 to 9 need nobody's permission. Step 10 does.

The order follows BGA's own `create-bga-game-project` agent skill (see the end of this page),
adjusted by what building the two tutorials showed.

## 0. Before writing code: the licensing question

Read [reference/lifecycle-licensing-release.md](reference/lifecycle-licensing-release.md) section 2.
The short version, from BGA's documentation:

- Anyone may build any game on Studio and test it there with their own test accounts.
- BGA only opens a game to all players if it is **published** (can be bought, or will be soon).
- A prototype, self-published or print-and-play game can reach **private alpha** at most: it runs on
  the real site, but only for people you invite.
- The licence is granted **to BGA by the rights holder**. For your own unpublished design that is
  you. The entry point is https://boardgamearena.com/gamepublishers.
- BGA staff, not the developer, move a game between statuses.

What BGA will accept for a specific unpublished game is not spelled out in the docs. If reaching
real players matters, contact BGA through that page early. Building and testing on Studio does not
depend on the answer.

## 1. Repository and project

1. Create the game's Git repository. Keep credentials, the welcome email and source art you do not
   want public out of it (copy this repo's `.gitignore`).
2. On Studio create a **game** project (https://studio.boardgamearena.com/studio#new-game). The name
   is permanent, lower case, and becomes the namespace. BGA expects the game's real name.
3. Pull the skeleton into a folder with the same name and commit it untouched:
   `python C:\GitHubPersonal\BGAStudioWork\tools\bga_sync.py pull <projectname>`.
4. Decide JavaScript or TypeScript. JavaScript needs no build and is what both tutorials use. Delete
   `src-disabled/`, `tsconfig.json` and `rollup.config.mjs` if staying with JavaScript.
5. Add a `CLAUDE.md` from [templates/game-repo-CLAUDE.md](templates/game-repo-CLAUDE.md).
6. Start a table with the unmodified skeleton to confirm deploy and play work.

## 2. Rules as text

Write `RULES.md`: the complete rules, not a summary. Components with exact counts, setup per player
count, turn structure, every action, timing, scoring, end condition, tie-breaks, variants. Describe
diagrams in words. Name every icon.

Then write `RULES-ANALYSIS.md`: a table of open questions and decisions (id, rule, question or
decision, status, what it affects). Coding turns up ambiguities that playing with friends never
did; record each ruling instead of burying it in code. As the designer you are the authority, which
is an advantage most BGA developers do not have.

Decide the first scope: the base game without variants or expansions.

## 3. State graph

Produce a table before any code:

| State | Type | Who acts | Actions | Goes to |
|---|---|---|---|---|

Group by who can act and when, not one state per rule sentence. Then implement the states as
stubs whose buttons only move to the next state, on both server and client, and walk the whole
graph on Studio from setup to game end. This catches flow mistakes while they are cheap.

## 4. Data model

- One ItemManager per family of physical pieces (cards, tiles, workers), with named locations.
- Scores through `playerScore`; resource tracks through counters; a handful of globals for things
  like the round number.
- For every field, write down who may see it.
- Static definitions (what card 17 does) live in PHP constants or a material file.

## 5. Setup

Implement `setupNewGame` for every supported player count and `getAllDatas` filtered per viewer.
Render the starting position with placeholder art
(`python tools/make_sprite.py placeholders ...`). Check each player's view and a spectator's.

## 6. Actions, one state at a time

For each state, in this order, then deploy and test before the next:

1. A read-only helper that computes the legal choices, written as plain PHP so it can be unit
   tested (see Hearts' `Rules.php`).
2. `getArgs` using it (private where it reveals hidden information).
3. The `act*` method: validate with the same helper, change data, notify, return the next state.
4. `zombie` calling the same action with a random legal choice.
5. The client state class: prompt, highlights, buttons, the `performAction` call.
6. The `notif_*` handler that animates the result.
7. A `debug_*` function if the state is slow to reach.

Milestone: the first complete turn playable by two test accounts.

## 7. Automatic states, scoring, game end, progression, statistics

Round preparation and clean-up, end triggers (including "finish the round" rules), final scoring,
tie-breakers (`playerScoreAux`), `GameResult`, `getGameProgression` from real game data, then
statistics that players would find interesting.

## 8. Layout and art

Arrange the table around the most frequent decision: source, destination, and what the player
compares. Follow [reference/guidelines.md](reference/guidelines.md) (action bar, tooltips,
confirmations, colour-blind cues, phone width). Replace placeholders using
[the art pipeline](07-art-pipeline.md). Add tooltips for every component and symbol.

## 9. Test

Run the whole checklist in [04-testing.md](04-testing.md) at minimum and maximum player counts and
for each option, then:

- a rule review: walk `RULES.md` section by section against the code,
- several complete games by zombie auto-play,
- the pre-release checklist in [reference/lifecycle-licensing-release.md](reference/lifecycle-licensing-release.md) section 6
  and the 10-point UX list in [reference/guidelines.md](reference/guidelines.md) section 31,
- translations: every visible string wrapped (toolbar "Dummy translations"),
- replay safety: see [reference/translations-and-replay.md](reference/translations-and-replay.md).

## 10. Beyond Studio

| Step | Who acts | Needs |
|---|---|---|
| Licence recorded at BGA | You as rights holder, via the publishers page | BGA's agreement |
| Fill in the Game Metadata Manager (box, description, images) | You | - |
| **Request private alpha** on the project page | You request, BGA admins grant | Licence; game starts and shows something |
| Invite players on the production site | You | Private alpha |
| Public alpha, beta, release | BGA admins and reviewers | Published game, reviewer approvals |

After a game is on production, changes that alter the database or state ids can break tables in
progress. See [reference/cookbook.md](reference/cookbook.md) section 15 and
[reference/backend-config.md](reference/backend-config.md) section 10.

None of step 10 has been done from this repo. It is described from the documentation only.

## Using an AI agent for this

- This repo's skill: [`.claude/skills/bga-studio`](../.claude/skills/bga-studio/SKILL.md). It points
  an agent at these docs, the sync tool and the test procedure.
- BGA's official skill `create-bga-game-project` (alpha quality, by BGA's own description) splits
  the work into the same workflows as steps 2 to 9 and insists on running them one at a time with a
  review and a commit after each. Download and install instructions:
  [reference/tooling-and-migration.md](reference/tooling-and-migration.md) section 11. The two
  skills complement each other: BGA's describes what to build in each workflow; this repo's
  describes how to deploy, play and verify on Studio, which BGA's leaves out.
- Whichever is used: one workflow at a time, deploy and play after each, commit after each.
