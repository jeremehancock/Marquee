# Development workflow — VSCodium, Claude Code & OpenSpec

How to develop Marquee in VSCodium with the Claude Code extension and the
OpenSpec spec-driven workflow, using the **`dev` branch for feature work and
testing** and **`main` for releases**.

---

## Branches & Docker image tags

CI publishes to Docker Hub automatically (see
`.github/workflows/docker-publish.yml`). Each run's title in the Actions list
says which tag it publishes (`Publish :latest`, `Publish :dev`), and its last
job's name says whether it also released a version:

| You push to… | Docker Hub tag | Use for |
| --- | --- | --- |
| `dev` | `bozodev/marquee:dev` | testing new work on a throwaway/staging instance |
| `main` | `bozodev/marquee:latest` | production (always the latest) |
| `main`, when `VERSION` names an unreleased version | also `bozodev/marquee:<version>` | pinned releases |

`main` is **always** `:latest`. A **versioned release happens automatically**:
when a push to `main` carries a `VERSION` that hasn't been released yet, CI also
publishes `bozodev/marquee:<version>` and creates the matching `v<version>` git
tag + GitHub Release. The version string always comes from the repo's `VERSION`
file. Every build also gets an immutable `sha-<short>` tag.

**Publishing waits for a green CI.** The publish workflow no longer races CI —
it runs only *after* the CI workflow (lint, static analysis, tests, and the
image smoke test on both amd64 and arm64) succeeds for that commit. A failing or cancelled CI publishes
nothing: no moving tag, no pinned version image, no git tag, no release. CI is
**push-only** — pull requests don't trigger it, so each commit is built exactly
once (its status still shows on the PR, because checks attach to the commit
SHA). That single build drives a single publish, and publishes for a branch
**queue** rather than cancel one another, so the automatic flow never produces a
skipped or cancelled build. You can still run the publish workflow by hand from
the Actions tab, which deliberately skips the CI gate.

**Check that the publish actually ran.** The publish is a separate workflow that
GitHub starts when CI finishes, and during a GitHub Actions incident it can start
many minutes late or not at all, with no failed run to show for it (this happened
twice on 2026-12-02). So after a push to `dev` or a merge to `main`, confirm a
`Publish` run appeared and finished, and that the Docker Hub tag moved. If none
starts within a few minutes of a green CI, run the workflow by hand on that
branch: on `main` with a new `VERSION` that does the full release. `/shipit` does
all of this for you.

**A weekly check watches the PHP in `:latest`.** The `php-currency` workflow
(`.github/workflows/php-currency.yml`) runs every Monday and fails when the
published `:latest` image runs an older PHP patch than php.net's newest for its
version line, once that release is more than seven days old. It publishes
nothing; the fix is a patch release, whose rebuild picks up the new PHP. See
[docker.md](docker.md#where-php-comes-from-and-how-it-stays-current).

**The loop:** build a feature on a branch off `dev` → merge into `dev` (CI
publishes `:dev`) → test the `:dev` image → **bump `VERSION` on `dev`** → open a
PR from `dev` into `main`. Merging publishes `:latest` **and** the pinned
`:<version>` in one step. See [Promoting & releasing](#promoting--releasing).

### A separate instance for testing `:dev`

Run a second container from the `:dev` tag, on its own port and its own
`/config`, so testing never touches your real posters:

```yaml
services:
  marquee-dev:
    image: bozodev/marquee:dev
    container_name: marquee-dev
    ports:
      - "1819:80"
    environment:
      PUID: "1000"
      PGID: "1000"
      TZ: "Etc/UTC"
      PLEX_SERVER_URL: "http://192.168.1.10:32400"
      # No credentials and no token: signing in to Plex is how you open
      # Marquee. Worth exercising that sign-in on :dev before every release —
      # it is the one path tests mock.
    volumes:
      - ./marquee-dev/config:/config
    restart: unless-stopped
```

Pull the newest dev build and restart with:

```bash
docker compose pull marquee-dev && docker compose up -d marquee-dev
```

---

## Part 1 — Set up VSCodium + Claude Code

### 1. Install the pieces

- **VSCodium** — https://vscodium.com/
- **Node.js 22.12+** — for the Claude Code and OpenSpec CLIs (OpenSpec 2.0 refuses older Node). https://nodejs.org/
- **Git**

### 2. Install the Claude Code CLI

```bash
npm install -g @anthropic-ai/claude-code
claude          # first run walks you through signing in
```

The CLI is the engine; everything below works from a terminal even if the editor
extension never installs.

### 3. Open the project and run Claude Code inside it

1. VSCodium → **File → Open Folder…** → your `Marquee` checkout.
2. **Terminal → New Terminal**.
3. Run `claude`.

Running `claude` from VSCodium's integrated terminal is the reliable path: it
picks up the repo, the `.claude/` commands, and OpenSpec context automatically.

### 4. (Optional) The Claude Code editor extension

The extension adds inline diffs and the ability to share your current
selection/file as context.

- When you run `claude` in a supported editor's integrated terminal, it offers to
  install the companion extension; accept it, then use `/ide` inside Claude to
  connect.
- **VSCodium caveat:** VSCodium uses the Open VSX registry, not Microsoft's
  Marketplace, so auto-install may be blocked. If it is: try installing "Claude
  Code" from Open VSX, install the bundled `.vsix` manually (Extensions →
  **⋯ → Install from VSIX…**), or just keep using the terminal — you lose only
  the inline-diff UI, not any capability. (Open VSX availability changes over
  time; the terminal workflow is the dependable fallback.)

### 5. Sanity-check the toolchain

```bash
composer install
composer test           # PHPUnit
composer stan           # PHPStan (level 10, max)
composer cs             # PHP-CS-Fixer (dry-run)
```

Keep these green — CI runs the same on every push.

### Seeing the actual exception: `DISPLAY_ERRORS`

One environment variable exists purely for this loop. Set `DISPLAY_ERRORS` to
`true` and the error handler renders the exception — message, class, and stack
trace — in place of the generic error page. The default is `false`.

**Leave it off anywhere reachable by anyone but you.** A stack trace names
filesystem paths, class layout, and configuration, which is exactly what someone
provoking an error is hoping to read. It is deliberately absent from the README's
configuration table: it is a development setting, not a knob an install is meant
to turn.

### Settings that stay in the environment

Most configuration now lives in the settings store on the `/config` volume,
seeded once from the environment on first start. Six variables deliberately do
not:

| Variable | Why it stays |
| --- | --- |
| `DATA_DIR` | The settings store lives inside it — reading it from the store would be circular |
| `POSTERS_DIR`, `SESSION_DIR` | Same class of problem, and the `/config` layout is documented as fixed |
| `DISPLAY_ERRORS` | Has to work when the store is what broke, so it must not depend on reading it |
| `UPDATE_REPO` | Points the update check at a fork or a local build. Offering it in the interface would let an install aim its update notice at a project that is not this one |
| `POSTER_SOURCE_URL` | Points Find Posters at a local API during development |

The first four are read straight from the environment on every start. The last
two are development overrides and, like `DISPLAY_ERRORS`, are kept out of the
README on purpose.

`PLEX_SERVER_URL` also stays in the environment, but for a different reason
entirely — it is a security control rather than a structural exception. See
[the README](../README.md#connecting-to-plex).

---

## Part 2 — OpenSpec in this repo

### What's already set up

- **`openspec/`** — `config.yaml` holds the project context and per-artifact
  rules that guide AI-generated specs. `openspec/specs/` is the source of truth
  once changes are archived; `openspec/changes/` holds in-flight proposals.
- **`.agents/skills/openspec*`**: the OpenSpec skills, committed to the
  repo with links to them in `.claude/skills/`, so Claude Code has them the
  moment you open the folder: `/openspec`, `/openspec-explore`, `/openspec-propose`,
  `/openspec-apply-change`, `/openspec-update-change`, `/openspec-sync-specs`,
  `/openspec-archive-change`.
- **`CLAUDE.md`** — loaded into every Claude Code session automatically. It
  carries the rules that apply while working (spec-first, the quality gates, the
  code conventions) and points here for the rest; `.claude/commands/shipit.md`
  stays the authority on the release flow itself.

### Install the OpenSpec CLI

```bash
npm install -g @fission-ai/openspec
openspec --version      # this repo uses 2.5.0
```

### The mental model

```
idea ─▶ /openspec-explore ─▶ /openspec-propose ─▶ (review) ─▶ /openspec-apply-change ─▶ commit/PR ─▶ /openspec-archive-change
             (think)        (write spec)      (you)      (build code)              (fold into specs)
```

A **change** lives under `openspec/changes/<name>/` and contains `proposal.md`
(why/what), `design.md` (how), `tasks.md` (checklist), and
`specs/<capability>/spec.md` (the delta — `## ADDED/MODIFIED/REMOVED
Requirements`, each with `### Requirement:` and `#### Scenario:` using **exactly
four** `#`). Archiving folds those deltas into `openspec/specs/`.

### The slash commands

| Command | Use it to… |
| --- | --- |
| `/openspec` | Ask where a change stands, get help, or edit `openspec/config.yaml`. Points you to the right skill below. |
| `/openspec-explore` | Think through an idea before committing to a change. No code. |
| `/openspec-propose` | Create a new change and generate all its artifacts. |
| `/openspec-apply-change` | Implement the tasks from a change (writes code). |
| `/openspec-update-change` | Revise an existing change's artifacts and keep them coherent. |
| `/openspec-sync-specs` | Sync a change's delta specs into the main specs without archiving. |
| `/openspec-archive-change` | Finalize a completed change and fold its deltas into the specs. |
| `/shipit` | Everything after `apply`: toolchain, commit, archive, PR, resync. |

Reach for `/openspec-propose` by default. `/openspec-explore` earns its cost when you
can't yet state what should be true once the work is done — a vague feature idea,
or a choice between approaches. For a bug with a known-correct behavior, propose
straight away and correct the artifacts with `/openspec-update-change` if they miss.

`/shipit` is the one to remember after that. It works out what state the change is
in and does the next step, so the order doesn't have to be memorized; run it
again whenever you come back. It never merges a PR and never archives before
you've validated the `:dev` image — both are yours.

### The raw CLI (alongside the slash commands)

```bash
openspec list                       # active changes + task progress
openspec show <change>              # view a change
openspec validate <change>          # verify structure (spec deltas, scenarios)
openspec archive <change>           # archive an implemented change
openspec --help
```

Always run `openspec validate <change>` before coding. It catches malformed
spec deltas (most commonly scenarios that don't use exactly four `#`). Fix every
warning it prints except "Requirement text is very long". Most existing
requirements explain their reasoning and run past 500 characters, and a
`MODIFIED` delta has to repeat a requirement's full text, so `--strict` (which
turns every warning into a failure) would fail almost any change that edits one.

### Traps that cost real time

Each of these was hit during the settings-in-app migration and is cheaper to
read than to rediscover.

**In a `MODIFIED` requirement, never rename a scenario.** The `#### Scenario:`
header is its identity — `openspec archive` compares headers against the current
spec and refuses the archive, reporting a dropped scenario. Reword the body
freely; keep the header byte-identical, and add new scenarios rather than
repurposing old ones.

**Overturning half a requirement means `REMOVED` + `ADDED`, not `MODIFIED`.**
Because a scenario cannot be dropped or repurposed, a requirement covering two
concerns that later diverge has to be retired whole — with `**Reason**` and
`**Migration**` — and the surviving half re-added under its own name.

**Documentation of the configuration surface is under test.**
`ConfigurationSurfaceTest` asserts both directions: which variables the README
must name, and which it must not. `DATA_DIR` and `POSTERS_DIR` are withheld from
every user-facing page so "back up `/config`" stays unconditional. Overturn the
decision in the `application-shell` spec before documenting one.

**Cron expressions cannot appear in a PHP docblock.** `*/6` contains the
character pair that closes a block comment, and the file stops parsing. Use a
`//` comment, or describe the schedule in words.

**Scheduled-slot identity is `YYYYMMDDnn`, never a timestamp.** Local midnight
plus N hours collides across a 23-hour daylight-saving day — that day's last
hourly slot equals the next day's first — and one run is silently skipped.

### Testing traps

**`tests/AppTestCase.php` splits the `$env` it is given.** Anything backed by a
`SettingKey` seeds the settings store and is then removed from the environment,
because a test configures an install rather than a compose file — a variable left
set raises the superseded notice on every page. Use `supersede()` when a leftover
compose variable is the point of the test.

**`makeApp()` deletes `settings.json` and re-seeds**, so a second `makeApp()`
erases what a save just wrote. To assert "the next request sees it", build a
container directly — `createApp(buildContainer([...]))` — over the store on disk,
or resolve config objects from `new SettingsStore($dataDir)`. See
`SettingsScreenTest::nextRequest()`.

**`FakePlexClient` filters by its own constructor argument**, not by the
container's `LibraryExclusions`. A functional test asserting an exclusion reaches
a screen has to hand the fake the stored list too.

**Adding a field to `SettingsForm` means updating the `submission()` / `form()`
helpers** in both `SettingsFormTest` and `SettingsScreenTest`, or every save test
fails at once.

**`/health` does not prove an s6 service came up** — nginx serves pages happily
while `svc-cron` is dead. Check `s6-svstat` explicitly; see
[docs/docker.md](docker.md).

---

## Part 3 — End-to-end: a feature on the `dev` branch

Say you want to add "export/import a backup of all posters."

1. **Start from `dev`:**

   ```bash
   git checkout dev && git pull
   git checkout -b feat/poster-backup
   ```

2. **Explore** (optional, for anything non-trivial):

   ```
   /openspec-explore  I want to back up and restore all posters and their Plex mappings
   ```

3. **Propose** the change and review the generated artifacts (tweak with
   `/openspec-update-change`):

   ```
   /openspec-propose  poster-backup
   ```

4. **Validate:**

   ```bash
   openspec validate poster-backup
   ```

5. **Apply** (write the code), then run the gates:

   ```
   /openspec-apply-change  poster-backup
   ```
   ```bash
   composer test && composer stan && composer cs
   ```

6. **Commit and open a PR into `dev`:**

   ```bash
   git add -A && git commit -m "Add poster backup/restore"
   git push -u origin feat/poster-backup
   # open PR: base = dev
   ```

7. **Test the `:dev` image.** Once merged into `dev`, CI publishes
   `bozodev/marquee:dev`; pull it on your test instance and try it for real.

8. **Bump the version on `dev`** (when this batch of work is ready to ship):

   ```bash
   git checkout dev && git pull
   echo "1.1.0" > VERSION
   git commit -am "Release 1.1.0"
   git push
   ```

9. **Promote & release:** open a PR from `dev` → `main` and merge it. Because
   `VERSION` names a version that hasn't been released yet, the merge publishes
   `bozodev/marquee:latest` **and** `bozodev/marquee:1.1.0`, and creates the
   `v1.1.0` tag + GitHub Release automatically. See
   [Promoting & releasing](#promoting--releasing).

10. **Archive** the change so the specs reflect reality:

    ```
    /openspec-archive-change  poster-backup
    ```

> If you prefer, you can commit directly to `dev` instead of using per-feature
> branches — the important boundary is `dev` (testing, `:dev`) vs `main`
> (release, `:latest`).

---

## Promoting & releasing

Releases are driven by the **`VERSION` file**, and everything happens on the
`dev → main` merge — no manual tagging.

- `main` is **always** `:latest`. Every merge to `main` refreshes `:latest`.
- If the merge carries a **new** version (a `VERSION` value with no matching
  `v<version>` tag yet), CI *also* publishes `bozodev/marquee:<version>` and
  creates the `v<version>` git tag + GitHub Release. The Release is what powers
  the in-app "Update available" notice.
- Merge to `main` **without** changing `VERSION` → just `:latest`; the existing
  pinned version is never overwritten.

So a release is simply: **bump `VERSION` on `dev`, then merge `dev` → `main`.**

### Step 1 — Validate on `dev`

Your work is merged into `dev`, CI has published `bozodev/marquee:dev`, and you've
tested that image on a throwaway instance (see the staging compose above).

### Step 2 — Bump `VERSION` on `dev`

The `VERSION` file is the single source of truth for the version number (it's also
what the app shows in its footer).

```bash
git checkout dev && git pull
echo "1.1.0" > VERSION
git commit -am "Release 1.1.0"
git push
```

> `dev` publishes `:dev`, so this also refreshes the `:dev` image — a good last
> chance to smoke-test the exact build you're about to release.

### Step 3 — Merge `dev` → `main`

Open a PR from `dev` into `main` and merge it. The workflow sees the new `VERSION`
and, in **one** run:

- pushes `bozodev/marquee:latest`,
- pushes `bozodev/marquee:1.1.0`,
- creates the `v1.1.0` git tag and a GitHub Release (auto-generated notes).

No manual tag and no second build, but do confirm that run really started and
finished (see "Check that the publish actually ran" above) before moving on.

### Step 4 — Keep `dev` in sync

Once `main`'s publish has finished (`:latest` and, for a release, the GitHub
Release), fast-forward `dev` so it doesn't drift behind `main` (the merge commit
and the auto-created tag live on `main`). Don't push `dev` while `main`'s publish
is still pending: that is what stopped the v2.16.2 release from publishing.

```bash
git checkout dev && git fetch origin && git merge --ff-only origin/main && git push
```

Merge `origin/main`, not `main`. This workflow never checks out `main` — PRs are
merged on GitHub — so the local `main` branch stays wherever it was when you
cloned. Merging it does nothing and still reports `Already up to date.`, leaving
`dev` unsynced while appearing to succeed.

`--ff-only` is the safety rail: if `dev` has picked up commits of its own, the
merge aborts instead of quietly creating a merge commit. That abort means real
divergence to look at — drop the flag and merge normally, or rebase.

### Release checklist

```
[ ] Feature validated against the :dev image
[ ] VERSION bumped on dev + pushed            → :dev rebuilt at the new version
[ ] Change archived (specs updated)           → code and specs ship together
[ ] dev → main PR merged                      → :latest + :<version>, tag + Release
[ ] dev synced with main
```

`/shipit` walks this list for you and will not skip the bump. Leaving `VERSION`
equal to the latest tag is the quiet failure to watch for: the merge still
publishes `:latest`, so nothing looks wrong, but no pinned image, tag, or
GitHub Release is created — and since the in-app update check reads Releases,
existing users are never offered the update.

### Notes

- Forget to bump `VERSION`? The merge still ships `:latest`; you just won't get a
  new pinned version. Bump it and merge again (even an empty/merge commit) to cut
  the release.
- Git tags are an **output** of releasing, never an input: nothing is triggered by
  pushing a tag. The publish workflow runs only when CI passes for a push to
  `dev` or `main`, and creates `v<version>` itself using `GITHUB_TOKEN` (which
  re-triggers neither CI nor the publish) — so there's no double build.
- The in-app update check compares against `UPDATE_REPO` (default
  `jeremehancock/Marquee`, and still an environment variable); turn the check
  itself on under **Settings → Updates**.
- Every build also gets an immutable `sha-<short>` tag, so you can always pull a
  specific commit's image (handy for rollbacks).
- Your local `main` branch goes stale, because this workflow never checks it out
  — PRs are merged on GitHub. That's harmless for releasing (Step 4 reads
  `origin/main`), but it quietly skews local comparisons: with a stale `main`,
  `git log main..dev` and `git diff main dev` report commits and changes that
  already shipped. Refresh it without checking out:

  ```bash
  git fetch origin main:main
  ```

  Prefer this over `git branch -f main origin/main` — both move the ref without
  touching your working tree, but `fetch` refuses a non-fast-forward, whereas
  `-f` would silently discard local commits if `main` ever had any.
- Want to re-release the same code under a new number? Bump `VERSION`, merge — the
  version number is independent of the tag name because it comes from the file.

---

## Cheat sheet

```bash
# Claude Code
claude                     # launch in the integrated terminal
/ide                       # (inside Claude) connect to the editor

# Quality gates
composer test              # PHPUnit
composer stan              # PHPStan level 10 (max)
composer cs                # PHP-CS-Fixer (dry-run)
composer cs:fix            # PHP-CS-Fixer (apply)

# OpenSpec CLI
openspec list
openspec show <change>
openspec validate <change>
openspec archive <change>

# OpenSpec via Claude Code
/openspec-explore          <idea>
/openspec-propose          <name-or-description>
/openspec-apply-change     <change>
/openspec-update-change    <change>
/openspec-sync-specs       <change>
/openspec-archive-change   <change>

# Branch → image tag
#   dev   → bozodev/marquee:dev                          (test)
#   main  → bozodev/marquee:latest                       (production, always latest)
#   main + new VERSION → also :<VERSION> + tag + Release  (versioned release)

# Cut a release (after validating on :dev)
#   1. bump the version on dev
git checkout dev && git pull
echo "1.1.0" > VERSION && git commit -am "Release 1.1.0" && git push
#   2. merge dev → main (PR)  → :latest + :1.1.0 + tag v1.1.0 + GitHub Release
#   3. once main's publish has finished, resync dev  (origin/main, not main: the local ref is stale)
git checkout dev && git fetch origin && git merge --ff-only origin/main && git push
```

### Repo layout

```
Marquee/
├─ CLAUDE.md          # always-loaded project rules for Claude Code
├─ public/            # web root (index.php, assets, sw.js)
├─ src/               # PHP: controllers, services, Plex client, config, DB
├─ templates/         # Twig views + partials/
├─ tests/             # PHPUnit (Unit, Functional)
├─ docker/            # s6 services, nginx and PHP config, auto-import cron
├─ bin/               # CLI entry points that ship in the image (cron, diagnostics, PHP currency check)
├─ scripts/           # marquee-plex-test.py (live Plex round-trip tester)
├─ docs/              # this file + configuration.md + testing.md + docker.md
├─ openspec/          # config.yaml, specs/, changes/
├─ .agents/skills/    # the OpenSpec skills (/openspec, /openspec-*)
└─ .claude/          # /shipit, plus links to the OpenSpec skills
```
