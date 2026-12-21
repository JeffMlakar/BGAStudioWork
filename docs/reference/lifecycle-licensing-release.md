# BGA game lifecycle: licensing, statuses, release and maintenance

The path of a game on Board Game Arena (BGA), from "may I build this?" to maintaining a released game. Written for a team bringing its own original design to BGA, with the published-game path alongside.

Where the current official docs and the older community wiki disagree, the official docs are followed and the difference is listed in [Unclear / verify](#12-unclear--verify). Wiki-only material is marked *(wiki)*.

## Contents

1. [The short version](#1-the-short-version)
2. [Licensing](#2-licensing)
3. [Choosing and creating a project](#3-choosing-and-creating-a-project)
4. [Statuses and who moves a game between them](#4-statuses-and-who-moves-a-game-between-them)
5. [Recommended build order](#5-recommended-build-order)
6. [Pre-release checklist](#6-pre-release-checklist)
7. [Requesting alpha, beta and release](#7-requesting-alpha-beta-and-release)
8. [Game metadata and media](#8-game-metadata-and-media)
9. [Post-release duties](#9-post-release-duties)
10. [Fixing an existing project](#10-fixing-an-existing-project)
11. [Where to ask](#11-where-to-ask)
12. [Unclear / verify](#12-unclear--verify)
13. [Sources](#13-sources)

---

## 1. The short version

1. Anyone may code any game in Studio. Getting it onto the production site is gated by a licence held by BGA.
2. BGA only opens a game to all players if it is a published game that can be bought somewhere, or will be soon. A prototype, self-published or print-and-play game stops at private alpha (invited players only) until it is published. *(wiki)*
3. The rights holder grants the licence to BGA, through https://boardgamearena.com/gamepublishers. The developer does not hold it.
4. You build and deploy; BGA admins change the status. You can only ask, with the "Request ... status" buttons.
5. Beta needs the rights holder's approval and reviewer approvals. The release date is BGA's decision.
6. After release you keep deploying fixes yourself, but changes that can break games in progress must be announced to BGA first.

## 2. Licensing

### 2.1 What a licence is and who holds it

- Nearly every game on BGA is an adaptation of a commercial physical game. The copyright owner must authorise BGA to host an online version. *(wiki)*
- The licence is an authorisation given **to BGA** by the owner of the game's digital rights. That is usually the original publisher, which may differ from the local publisher named on a translated box. *(wiki)*
- Every non-public-domain game on BGA has such an authorisation. *(wiki)*
- Publishers pay BGA nothing for this. They only need to give their agreement; most want a formal agreement, so BGA signs a contract with them. *(wiki)*
- Public domain games need no licence, but ask Studio support first so BGA can decide whether the game is popular enough to belong on the site. *(wiki)*

### 2.2 What you may and may not do before a licence exists

| Activity | Without a licence |
|---|---|
| Create a Studio project and write code | Allowed. The wiki says developers may start any project in Studio. |
| Play and test on Studio | Allowed. |
| Move to production, including alpha | Not allowed according to the wiki pre-release checklist: BGA must hold a licence for a project to move to production "even to alpha". You may work through the rest of the checklist meanwhile. |
| Go live to all players | Rejected at review if BGA holds no licence. |

The official guide is blunter: do not start a project until you are sure BGA has a licence, or it will never be published. It also says the first real game (after at least one tutorial) "must" be chosen from the Available Licenses list. See section 12 for how this sits with bringing your own design.

### 2.3 An original, self-designed game

What the docs say, and nothing more:

- BGA will only make accessible to everyone a published game that can be bought somewhere, or will be in the near future. *(wiki)*
- Prototypes, self-published games, print-and-play games and similar can be coded in Studio. On production they go no further than **private alpha**: only friends you invite can play, not all BGA players, until the game becomes published. *(wiki)*
- If you are the publisher, represent the publisher, or are the licence owner (the wiki's example: the author of an unpublished game), go to https://boardgamearena.com/gamepublishers and contact BGA by email. That page has an email template. *(wiki)*
- The official guide says the same thing from the developer's side: if you are in contact with the publisher, ask them to submit the game licence at https://boardgamearena.com/gamepublishers.

Practical reading for the designer of an original game:

1. The designer (as rights holder) is the party that grants BGA the licence, using the publishers page above.
2. Expect private alpha to be the ceiling until the game is commercially published or has a credible near-term publication.
3. Contact BGA through the publishers page early, before investing heavily, to confirm what they will accept for this specific game.

What exactly BGA asks of the rights holder on that page (documents, proof of publication, contract terms) is not in the docs read for this file. See section 12.

### 2.4 A published game that is on the Available Licenses list

1. Find it at https://studio.boardgamearena.com/licensing (Studio login required).
2. Check the projects list (https://studio.boardgamearena.com/projects) to see whether someone is already developing it. If so, ask to join. Check whether an existing project is still active; it may be abandoned.
3. Request the art files straight away with the **Request Art Files** button on the Studio licence page. Admins may already have them or may need to ask the publisher, which takes time. This contact also re-confirms the licence is still valid. If you are in direct contact with the publisher, asking them yourself is usually faster.
4. Try to establish contact with the publisher or designer before developing. The publisher must approve the adaptation during alpha; without publisher support the game stays private indefinitely. *(wiki)*
5. You can keep working while waiting for art, but the game cannot be published without it.

### 2.5 A published game that is not on the list *(wiki)*

- **Step 0, popular game** (roughly BGG top 1000): BGA has probably already asked and been refused, or is developing it privately. Ask on the developer forum or Discord before going further.
- **Step 1, find the rights owner.** Usually the original publisher. Clues: the country of first publication; the copyright notice at the end of the rules; when two publishers are on the box, the lesser-known one is often the original. If the game uses a prestigious third-party licence (film, TV, famous novel), stop: an online adaptation is almost certainly impossible.
- **Step 2, is the publisher already working with BGA?** Check the publisher list on the Available Licenses page. If the publisher is listed as "not working with BGA", stop.
- **Step 3, publisher already works with BGA.** BGA does not ask a publisher for more than one game at a time. If that publisher already has a licensed game waiting or in development, help finish that one, then ask BGA to request yours. If not, use the "template email" link at the top of the licensing page to generate a request email to the publisher. If unsure, file a Studio support request.
- **Step 4, publisher never worked with BGA.** If you have already developed a game on BGA, use the same "template email". If this is your first BGA game, BGA advises starting with a game already on the list, because licence requests are stronger from developers who have shipped. If you know someone at the publisher personally, point them to https://boardgamearena.com/gamepublishers.

### 2.6 Things you must not do with licensed material

- Do not commit the publisher's original graphics files to your own Git repository.
- Do not commit a file containing your SFTP password.
- Have a licence for any expansion you add. Implement only official variants; no house rules.

## 3. Choosing and creating a project

1. Complete at least one tutorial first.
2. Read the framework documentation quickly before starting, so you do not rewrite something that already exists.
3. Optional: study other projects. Almost all BGA projects are listed at https://studio.boardgamearena.com/projects. Request read-only access and the project appears in your FTP folder for local study. Some use older framework versions; when in doubt, follow the framework documentation.
4. Create a new GAME project in Studio (https://studio.boardgamearena.com/studio#new-game).
5. **Project name.** BGA wants the correct formal name of the game as the project name (`agricola`, not `myagricolaproject`). *(wiki)* If that name is already taken:
   - contact that project's administrator about working together;
   - if they do not answer, or the project is invisible because it was soft-deleted for inactivity, ask Studio support for access;
   - or continue under another name and sort it out at the alpha request (section 7.1).
6. Set the project up the same way as the tutorial project.
7. Create a Git repository (or similar) for history, respecting section 2.6.
8. Get the latest English rules (usually a PDF from the publisher's site) and read them completely to identify states, table options and other needs.
9. Make the game look right in the game selector early: fill in `gameinfos.jsonc` and add the metadata images (section 8), even before the game is playable.

## 4. Statuses and who moves a game between them

### 4.1 Current names (official guide)

| Status | Where it runs | Who can play | How it is reached | Who does it |
|---|---|---|---|---|
| Studio (development) | Studio only | You and your Studio test accounts | Create a project | You |
| Private alpha | Production | People you invite (publisher, designer, friends) | Create a build, click **Request PRIVATE ALPHA status**. Admins check that the game starts and has something to show. | BGA admins |
| Public alpha | Production | BGA's alpha reviewer community | Finish the pre-release checklist, have no blocking bug reports, click **Request PUBLIC ALPHA status**. Admins check the game. | BGA admins |
| Beta | Production | All players | Enough reviewer approvals (10 or more) and the publisher's approval, then click **Request BETA status**. | BGA admins |
| Final release | Production | All players | BGA decides the date; the publisher may ask BGA for a date. A "silent release" skips the release news and can happen at any time. | BGA |

Things that unlock per status:

- **Private alpha:** the production Game Metadata Manager; the production game page (`https://boardgamearena.com/gamepanel?game=<name>`); bug report emails; self-service deployment of new builds.
- **Beta:** community translation, and tutorial creation.

### 4.2 Legacy names *(wiki lifecycle table)*

| Wiki step | Reached by | What happens |
|---|---|---|
| Initial | Joining the developer programme | Join a team or create a project |
| Assigned | Choosing a game | Development can start |
| Pre-alpha | Having written some code | Development; BGA can help with the framework |
| Alpha | Completing the pre-release checklist and telling BGA | BGA review against the guidelines; publisher review (publisher, designer, BGA and you test together and separately); alpha testers play, rate and approve. You can invite non-alpha-testers directly: they can then play the game on their own but cannot give approvals. |
| Public beta | Publisher approval plus enough reviewer approvals | Everyone can play; expect bug reports in the first days |
| Gold | The game is stable; the publisher emails `publishers@boardgamearena.com` to request the official release | BGA and the publisher agree a launch date; BGA announces it in the news |

"Gold" is the wiki's word for the final release. Major later changes can send a game back from gold to public beta (section 9.8).

## 5. Recommended build order

From the official walkthrough. Start with simplified rules and get that version working before adding the rest.

Simplify first:

- Leave expansions and advanced rules for later; begin with basic rules.
- If rules differ by player count, start with the simplest count (for example restrict to 4 players).
- If there are many unique cards, start with a couple of card types in many copies.

Then, in order:

1. **Game information:** player count, game name, BGG ID, tie-breaker rule.
2. **States with basic navigation:** create the visible (active player, multiple active player) and invisible (game) states in front and back ends, with temporary buttons to move between them. Check the flow.
3. **Visuals:** show board and player zones. Crop and resize art and save as WebP.
4. **Stored game state:** create the game items (cards, dice and so on) and their managers; implement the rulebook's setup. BGA handles player setup.
5. **Possible actions:** for each state compute the legal actions and send them to the front end.
6. **Actions:** implement them and update the managers; use `$this->bga->globals` for values that must survive between states. Remove the temporary buttons. Every action sends notifications clear enough for a turn-based player.
7. **Zombie players:** a zombie method for every state (random move, call the action function, return its result).
8. **Notification handlers:** a matching `notif_` function per notification. After the animation the display equals what a refresh would show.
9. **Score:** update `bga->playerScore` whenever the score changes (or in the `EndScore` state for end-only scoring); set tie-breakers in `bga->playerScoreAux`.
10. **Game progression:** implement `getGameProgression` and add `updateGameProgression: true` to the relevant states.
11. **Remaining rules, expansions and variants:** new entries in `gameoptions.jsonc`.
12. **User preferences:** `gamepreferences.jsonc` (examples: colour-blind support, auto-confirm with a timer). They must not change the rules.
13. **Tooltips**, translatable with `_()`.
14. **Translations check** with the Dummy translations control.
15. **Theme:** background, sounds, fonts, limited to the game area.

A private alpha can be requested as soon as the basic game works, to show the publisher or designer, or left until everything is ready.

## 6. Pre-release checklist

From the wiki checklist, which the official walkthrough tells you to complete before requesting public alpha. Numbering here is this file's own.

### Licence

1. [ ] BGA holds a licence for the game. Without one the project cannot move to production. You may continue with the rest of the list in the meantime.

### Metadata and assets

2. [ ] Game meta-information (`gameinfos.jsonc`) is correct and current.
3. [ ] The box image is a 3D view of the game box (if available) with a transparent surround, not white. The publisher image is correct.
4. [ ] All requested images are uploaded in the Game Metadata Manager (section 8).
5. [ ] No unused images remain in the `img` directory.
6. [ ] Multiple images such as cards are combined into sprites.
7. [ ] No single image exceeds 4 MB.
8. [ ] Total size does not exceed 15 MB; compress otherwise (re-encoding to an indexed palette helps a lot). A legitimate reason for more (for example expansions) must be noted in the alpha request.
9. [ ] Extra fonts are freeware, live in the `fonts` directory, and come with a `.txt` file giving the licence.
10. [ ] Sounds live in the `sounds` directory.

### Server side

11. [ ] Each player gets extra time when their turn starts (`giveExtraTime()`).
12. [ ] Game progression is implemented (`getGameProgression()`).
13. [ ] Zombie turns are implemented (the `zombie` functions in the state classes) and tested.
14. [ ] Meaningful statistics are defined and implemented (total points, points from each source, and so on).
15. [ ] Notification messages are meaningful but not excessive; more log lines slow loading.
16. [ ] Tie-breaking is implemented with the auxiliary score and its description is set in the metadata.
17. [ ] No programmatic transaction management and no implicit-commit queries (schema changes, `TRUNCATE`) during normal play.
18. [ ] The DB schema is sufficient for the whole game and reasonable for future expansions. Schema changes after release, even in alpha, are painful.

### Client side

19. [ ] Server actions (`bgaPerformAction` / legacy `ajaxcall`) are sent only on a player's own interface action, never programmatically. Violations cause race conditions and deadlocks and can break replays and tutorials. Allowed exception: a timed no-op move, whose timer cancels itself if the state changes automatically (for example during a replay).

### User interface

20. [ ] The UI guidelines have been reviewed (`guidelines.md`).
21. [ ] All English messages checked: punctuation, capitalisation, present tense in notifications, gender-neutral wording.
22. [ ] Elements that do not fill the horizontal space are centred.
23. [ ] If elements blur or pixelate under browser zoom, use higher-resolution images with `background-size`.
24. [ ] Non-self-explanatory graphics have tooltips.
25. [ ] All strings are ready for translation, verified with dummy translations (`translations-and-replay.md`).
26. [ ] CSS classes carry a game-specific prefix (for example a trigram: `vla_selected`).
27. [ ] Optional: ask other developers on the developer forum for design advice and outside testing.
28. [ ] The game is readable in dark mode.

### Special testing

29. [ ] Tested with **Use minified JS** and **Use minified CSS** on the manage game page (commit in Studio first). This catches the "stuck on Connecting to game" failure before alpha.
30. [ ] Tested as a spectator (the red arrow next to "Test spectator" under the player panels): all public information visible, no private information. All test players 0 to 9 must be in the players group.
31. [ ] Tested with in-game "replay from this move" (click a log entry).
32. [ ] After a finished game, the full replay ("Replay game" on the table page) runs from start to end without errors.
33. [ ] Works in Chrome and Firefox at least; Edge and Safari strongly recommended.
34. [ ] Works on a mobile device, or at least in Chrome's small-screen mode.
35. [ ] Tested in real-time mode; players run out of time on default clocks unless `giveExtraTime` is called before each turn.
36. [ ] Checked against the waiting screen; otherwise the game start can fail.

### Cleanup

37. [ ] Unnecessary `console.log` and tracing removed from JS (the minifier strips `console.log` but not `console.error`).
38. [ ] Unnecessary debug logging removed from PHP.
39. [ ] Copyright headers in every source file carry your name.
40. [ ] Unneeded files removed from the main folder (some can go in a `misc` folder).
41. [ ] TypeScript and SCSS sources are in `src`, not `modules` (`modules` is deployed to production).

### Static analysis

42. [ ] Run **Dry run build** from the project's control panel page; it automates some of the checks above and lists the translation keys.
43. [ ] A **Check project** button also exists; the wiki notes it may be obsolete.

Also complete the official 10-point UX list in `guidelines.md`, section 31.

## 7. Requesting alpha, beta and release

### 7.1 First move to production (alpha)

1. Make sure the project name is the game's formal name. If it is not:
   - if no project of that name exists, copy your project to a new one named exactly after the game (no prefix or suffix);
   - if one exists, carry on; an admin will have to recover that project and overwrite it. After requesting alpha, reply to the automatic email with the correct name.
2. On the manage game page, use **Build a new release version** to create a build. Read the build log and confirm it succeeded: a new entry appears under "Versions available for production".
3. Click the request button above that build: **Request PRIVATE ALPHA status** or **Request PUBLIC ALPHA status** (the wiki calls it "Request ALPHA status" and notes that private alpha means you invite people manually instead of being visible to all reviewers).
4. You cannot deploy to production yourself until admins have done this first alpha deployment.
5. The button files a ticket and you receive a confirmation email. Reply to it with: *(wiki)*
   - whether the project name is final or needs renaming (now part of the submission form);
   - your production BGA username, so admins can make you game admin in production;
   - for private alpha: BGA usernames of the other admins, usually the publisher or designer;
   - the licence or alpha-approval email from the publisher, if you have it;
   - an explanation of any exception to the checklist (asset size, custom fonts and so on).
6. Wait. When admins publish they email you the next steps. After two weeks or more with no response, ping them again.

Admin criteria: for private alpha, the game starts and has something to show; for public alpha, admins "check your game" (the wiki describes a BGA review against the guidelines plus a publisher review, with BGA helping you address remarks).

### 7.2 Once in private alpha

On the production game page, add where you can:

- links to the rules (several languages if available);
- links to teaching videos;
- a link to the official game website in the "On the web" section;
- consider writing a rules summary.

Community members can add these too. The one hard requirement is that the English rules are available before the next step.

You keep developing in Studio while testers play the last version you built and deployed. To ship a fix or feature, build and deploy (section 9.2).

### 7.3 Alpha to beta

1. The publisher (rights holder) must approve the implementation, unless the game is public domain.
2. Reviewer approvals: the official guide says 10 or more. The wiki calls 10+ recommended but not essential, from reviewers "with rank > 3.5", and with not too many open bugs; a well-received game (preferably rating 4.5 or higher) with no pending issues may pass at admin discretion.
3. Click **Request BETA status** above your latest build. This files a ticket and sends a confirmation email.
4. BGA needs to see the publisher's approval. If you are in contact with the publisher, reply to the automated beta email with them in CC so they can reply with their approval.

### 7.4 Final release

- BGA decides the release date. The publisher can contact BGA to ask for one; the wiki gives `publishers@boardgamearena.com` and says the publisher must send the request.
- BGA announces the release in the news, unless it is a silent release.

## 8. Game metadata and media

### 8.1 Game Metadata Manager

The portal for tags, media and metadata. Open it with the **Game Metadata Manager** link on the manage game page, which picks the right version:

- Studio: https://studio.boardgamearena.com/controlpanelgames, used before the game reaches private alpha.
- Production: https://boardgamearena.com/controlpanelgames, used from private alpha onward.

Changes made on production do not flow back to Studio automatically. On the Studio manage game page click **Sync metadata from production** to fetch them.

It has three sections: Media, Tags, Metadata.

### 8.2 Media: every image

These represent the game on the BGA site and are separate from in-game art.

| Image | Required? | Format | Dimensions | Max file size | Rules |
|---|---|---|---|---|---|
| Box | Required | WebP (or PNG) | Shown at 280 x 280 px; no upload size stated | Not stated | 3D picture of the physical box as seen in an online shop. Prefer the original publisher's edition whose art matches the adaptation. Transparent background, no shadow. https://boxshot.com/3d-box/ can generate one. One image on Studio; per-language images once deployed, English as fallback. |
| Icon | Required | WebP (or PNG) | Shown at 50 x 50 px; no upload size stated | Not stated | Makes the game recognisable in lists of games and tables. Use a distinctive part of the cover, such as the title. Transparency not needed. No border. |
| Title | Required | WebP (or PNG) | Exactly 2000 x 2000 px | 2 MB | Displayed instead of the game name as text. Transparent background; must read well over the banner. One on Studio; per-language once deployed. Without a localised image the English title shows, plus a subtitle with the localised name when it differs. Positioning guide: https://en.doc.boardgamearena.com/images/d/df/Title_guidelines.png |
| Publisher | Optional (when there is no publisher) | WebP (or PNG) | Exactly 280 x 280 px | 2 MB | Publisher logo for the game page. May be transparent. |
| Banner | Required | WebP (or JPG) | 1386 x 400 px | 2 MB | No text. Atmospheric image (part of the cover or a promotional picture). The box overlaid on its left must stand out and the title must be readable over it. |
| Display | Recommended | WebP (or JPG) | Height 400 to 760 px; width at most 1.5 times the height | Not stated | Carousel on the game page; up to 10 images. Close-ups of cards, board details, a physical game in progress. Not screenshots of the BGA adaptation. |
| Major Variant | Optional | WebP (or PNG) | 280 x 280 px | Not stated | Accompanies major table options. Defaults to the box image. |

### 8.3 Tags

- Tags are the filters on the production games list (https://boardgamearena.com/gamelist).
- Use the Classification section of the game's BoardGameGeek (BGG) page as a guide.
- The "Awarded game" tag requires first place in one of the major awards on BGG's Gaming Industry Awards list.
- The docs read do not list the available tags; see them in the Game Metadata Manager.

### 8.4 Metadata fields

An **Auto-fill** button copies artist(s), designer(s), publication year and minimum age from the BGG page. It only fills empty fields.

| Field | Content |
|---|---|
| Artist(s) and Designer(s) | Comma-separated when more than one |
| Publication year | Year of first publication; negative for BC |
| Complexity | 0 (extremely simple) to 5 (extremely complex) |
| Luck | 0 (none) to 5 (entirely luck) |
| Strategy | 0 (none possible) to 5 (entirely strategy) |
| Diplomacy | 0 (no interaction) to 5 (entirely interaction and discussion) |
| Description | Presentation text for the game page, as an array of paragraphs. Plain text only, no HTML or formatting. Aim for 100 to 150 words in total (about 6 to 9 lines). |
| Minimum age | As on the box ("10+" becomes 10) |
| Zombie Mode level | Technical; see the zombie mode docs |
| Game page warning | Only after discussing with admins and getting their approval |
| Custom "buy this game" button | Default is an Amazon search for the game name. You may give another URL and website name; the label becomes "Buy on <name>". |

### 8.5 Other game-page and project resources

- `gameinfos.jsonc`: player count, game name, BGG ID, tie-breaker description and the other meta-information. Fill it from the game's BGG page.
- Rules links, teaching videos, official website, rules summary: added on the production game page from private alpha (section 7.2). English rules are mandatory before public alpha.
- Strategy tips / game helper wiki below the game area: community-editable; seed it with helpers and scoring tips.
- Bug clarifications wiki page for reporters: section 9.1.
- Preview video on the game page: generated by BGA from a chosen replay (`translations-and-replay.md`).

### 8.6 Art to request from the publisher

Request as soon as the project starts:

- print files for cards, boards and other components (PDF print files are ideal; extracted WebP or PNG is fine);
- 2D images of any 3D pieces, from the angle you will show;
- thematic backgrounds and other extras;
- the metadata images (only required when moving to alpha, but ask early);
- text-free versions of components so translatable text can be overlaid, plus the English version as the source text.

## 9. Post-release duties

"Release" here means any status on production. Everything may still be changed, with the cautions below.

### 9.1 Bug reports

- Reports arrive at https://boardgamearena.com/bugs and by email from private alpha onward.
- Check them in the days after publication and periodically after.
- For each fix: build, deploy, reply to the report, mark it fixed.
- You can write a "bug clarifications" wiki page for reporters. On the bugs page click "Create a new report", choose "About a game...", enter a table number where your game was played, then **tab out of the table number field**. Admins of the game see an "Edit bug clarifications Wiki page" button; other players see a link to read it. *(wiki)*
- A bug report's saved state can be loaded into a Studio table from the debug toolbar or from the bug report page.

### 9.2 Deploying an update to production

From the game's Studio control panel page (`https://studio.boardgamearena.com/studiogame?game=<name>`):

1. In **Build a new release version**, enter release notes (fixed bug X, added feature Y).
2. Press **Commit & build a new version now**.
3. Keep the build dialog open and confirm it shows no errors. Errors mean the build failed.
4. Find the new build (the latest; confirm by the release note) and press **Deploy to production**.
5. Keep the deploy dialog open and confirm it shows no errors.
6. Verify: "Online version" in the control panel shows the new version, and so does the Credits section of a running game.
7. Post an update announcement on the game's group page, usually from the release notes.

The same build-and-deploy process is used at every stage after the first alpha deployment.

### 9.3 Version mismatch at deployment *(wiki)*

- New PHP takes effect immediately. New JS, HTML and CSS only take effect when a player reloads the page.
- Old client code talking to new server code causes hard-to-reproduce bugs.
- The wiki says a game "should definitely" implement a force-refresh-after-deploy mechanism (BGA Studio Cookbook, "Force players to refresh after new deploy"), and for very popular games also consider locking table creation during a deploy (Cookbook, "Disable / lock table creation for new deploy").

### 9.4 Changes that break games in progress

Ask of every change: is it safe for a table that is mid-game? If not, BGA must be told. Examples that break running games:

- a change to the database schema (`dbmodel.sql`);
- a new global variable or game option that is read during play (if only read during setup it should be safe);
- changing the ID of an existing game state (adding new states is fine);
- changing the flow between states (players sitting in a state take the new path).

When unavoidable:

1. Group all such changes into one version so the game is blocked only once.
2. Tell BGA explicitly that the update can break games in progress, so they can block the game briefly.

### 9.5 Database schema changes on a live game

1. Change `dbmodel.sql` so new tables get the new schema.
2. Add the same change to `upgradeTableDb($from_version)` in the game class, guarded by version:
   - the version in production has the form `YYMMDD-HHMM`; compare `$from_version` against it as the number `YYMMDDHHMM`;
   - write every table name in the SQL with the prefix `DBPREFIX_`;
   - run it through `applyDbUpgradeToAllDB($sql)`. This applies the change to the live game tables and to the framework's copies (savepoint tables; the wiki also names `zz_replay...` and `zz_savepoint...` tables). All copies must share the main table's schema or the game can be blocked.

   ```php
   public function upgradeTableDb($from_version)
   {
       if ($from_version <= 2501151230) { // production build 250115-1230
           $sql = "ALTER TABLE DBPREFIX_mytable ADD `my_col` TINYINT UNSIGNED NOT NULL DEFAULT 0";
           $this->applyDbUpgradeToAllDB($sql);
       }
   }
   ```
3. If the game uses `db_undo_support`, an undo can restore an older database and `upgradeTableDb` can run again. Make the upgrade idempotent, for example by checking `SHOW COLUMNS FROM <table> LIKE '<column>'` before adding the column. *(wiki)*
4. From beta onward, tell BGA before releasing. They can stop real-time games during the update so only turn-based tables go through the live upgrade.
5. Avoid schema changes if at all possible.

Testing an upgrade in Studio:

- Current way: write a debug function (for example `debug_testUpgradeTableDb(int $version = 0)`) that calls `$this->upgradeTableDb($version)` and run it from the debug toolbar.
- *(wiki)* Full rehearsal: commit your work; in the version control tools use "Display commit log", find the revision that matches production and "Overwrite working copy with this revision"; start a table; restore your latest code (same tool with `head`); open the game database; in table `global` set the row with id 300 (default 999999999 on Studio) to the production version number; refresh the game page so `upgradeTableDb()` runs; check the database.

Note: MySQL is 5.7 in production and 8.0 on Studio, so SQL that works on Studio can still fail in production.

### 9.6 Game options and statistics

Options:

- Never change an option ID once the game is in production: it breaks ongoing games and option statistics. Never reuse the ID of a deleted option.
- Adding an option: tell BGA which value Arena mode should use.
- Removing an option or changing an ID breaks the Arena configuration and blocks new Arena games: coordinate with BGA so they update it as you deploy.

Statistics:

- Statistic IDs must be 10 or greater.
- A statistic added later is inaccurate for games already in progress.
- To change a statistic, modify it in place. Deleting and recreating it changes the ID and loses all history.
- Do not remove statistics from a published game, and do not reuse a deleted statistic's ID.

### 9.7 Translatable strings after release

Changing a translatable string discards every community translation of it. Before changing one:

- English typo only: fix the English *translation* of the string, not the source string.
- Meaning changed: you must change the source string, so the old translations are invalidated.
- A similar string already exists in the game: reuse it exactly and inherit its translations.

### 9.8 Communication and major changes

- As developer you administer the game's player group ("<game>'s players") and can post news there. Announce fixes and additions.
- Tell BGA about major changes such as a new expansion or a large rewrite. They may move the game from gold back to public beta to encourage bug reports, and may publish news.

### 9.9 Versioning and hotfixes

- Each build gets a version number of the form `YYMMDD-HHMM`. Builds are listed under "Versions available for production"; the deployed one is the "Online version".
- The docs describe no separate hotfix path: a hotfix is a normal build plus deploy.
- Studio has built-in version control ("Display commit log", "Overwrite working copy with this revision") that lets you return to the production revision.
- Tutorials are tied to the game version their replay was recorded on. A new version stays compatible only if it still accepts the move notifications of the old one; for example, expecting a new parameter in an existing notification breaks old tutorials. The game developer can repoint a tutorial via **Tutorials** in the Game Metadata Manager, and clear the value to revert. *(wiki)*

## 10. Fixing an existing project

1. Find the project in Studio's Projects menu (https://studio.boardgamearena.com/projects) and request read-only access. If it is not listed, open a support ticket (https://studio.boardgamearena.com/support).
2. With access to the manage game page you can read the code and locate the bug.
3. The project administrators are in the right-hand column with links to their Studio and BGA accounts. Check whether they have logged in recently.
4. **An active maintainer exists:** contact them, on their BGA account first. They may fix it using your analysis, or give you admin access.
5. **No active maintainer:** open a support ticket asking for access.
6. **With admin access:** test the fix and release it exactly as for your own project (section 9.2).

## 11. Where to ask

- General development questions: the community first. Developer Discord (https://discord.gg/YxEUacY; if the invite fails see https://forum.boardgamearena.com/viewtopic.php?f=12&t=17403) or the Development forum (http://forum.boardgamearena.com/viewforum.php?f=12).
- Questions only BGA can answer: Contact Us / Support at https://studio.boardgamearena.com/support, linked at the bottom of every Studio page.
- Licensing from the rights holder's side: https://boardgamearena.com/gamepublishers; release requests from the publisher: `publishers@boardgamearena.com` *(wiki)*.

## 12. Unclear / verify

1. **Can an original, unpublished game reach private alpha without a licence?** The wiki licences page says prototype and self-published games can go to private alpha but no further. The wiki pre-release checklist says BGA must hold a licence for a project to move to production "even to alpha". Most likely the designer grants the licence as rights holder and both statements hold, but the docs do not say so. Confirm with BGA.
2. **"Must choose from Available Licenses" for a first project.** The official guide states this as a requirement for the first real game. The wiki only "advises" it, and separately invites authors of unpublished games to contact BGA. Whether BGA will accept a designer's own game as a first project is not stated.
3. **What BGA requires from the rights holder.** The docs only say publishers pay nothing, need to give their agreement, and usually sign a contract. The content of https://boardgamearena.com/gamepublishers (forms, proof of publication, terms) was not among the files read.
4. **What counts as "published" or "will be in a near future".** No definition (crowdfunding, small print runs and print-on-demand are not addressed; "self-published" is listed among the kinds that stop at private alpha).
5. **Status names differ.** Official: private alpha, public alpha, beta, final release. Wiki: initial, assigned, pre-alpha, alpha, public beta, gold. Button labels in the wiki ("Request ALPHA status") may be older than the official ones.
6. **Beta approvals.** Official: "enough reviewer approvals (10 or more)". Wiki: 10+ recommended but not essential, admin discretion at rating 4.5 or higher. The wiki's "reviewer with rank > 3.5" is not explained.
7. **Who triggers the final release.** Official: BGA decides the date and the publisher may request one. Wiki: the publisher must email BGA to request it.
8. **Asset size limits.** Wiki checklist: 4 MB per image, 15 MB total. Official game-art page: about a dozen images of at most 2 MB each (a recommendation). Separate hard limit: 4096 x 4096 px per image.
9. **Box and icon upload dimensions.** Only display sizes (280 x 280 and 50 x 50) are given, with no required upload size or file size limit.
10. **Studio Game Metadata Manager.** The metadata page gives a Studio URL for use before private alpha, but the table-options page says Major Variant images cannot be tested in Studio because "there is no Studio version of the Game metadata manager" and the game must be at least in alpha. The Major Variants section may simply be production-only.
11. **Blocking a game yourself.** The wiki says a control-panel feature to block and unblock a game was coming "in the near future". Whether it exists now is not stated.
12. **Force-refresh on deploy.** The wiki recommends a Cookbook recipe because the framework did not handle version mismatch automatically. The current official docs read here do not say whether that is still needed.
13. **"Check project" button** is described by the wiki itself as possibly obsolete.
14. **Legacy `upgradeTableDb` location.** The wiki places it in `<game>.game.php` and calls `self::applyDbUpgradeToAllDB`. Current projects use `modules/php/Game.php`.

## 13. Sources

Official (current):

- https://doc.studio.boardgamearena.com/get-started/before-starting-real-project/
- https://doc.studio.boardgamearena.com/get-started/start-real-project/
- https://doc.studio.boardgamearena.com/get-started/fixing-existing-project/
- https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/
- https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/media/
- https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/metadata/
- https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/tags/
- https://doc.studio.boardgamearena.com/framework-documentation/guidelines/
- https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-art/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-database-model/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-statistics/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/table-options/
- https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/debug/
- https://doc.studio.boardgamearena.com/get-started/projects-and-framework/ (MySQL versions)

Community wiki (older, may be outdated):

- https://en.doc.boardgamearena.com/BGA_game_Lifecycle
- https://en.doc.boardgamearena.com/BGA_Game_licenses
- https://en.doc.boardgamearena.com/Pre-release_checklist
- https://en.doc.boardgamearena.com/Post-release_phase
- https://en.doc.boardgamearena.com/Tutorials_checklist
