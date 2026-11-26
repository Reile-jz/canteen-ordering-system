# C.O.S.T. — READ TO NAVIGATE

**What this is:** the directory of every Markdown (`.md`) document in this project. Only the `.md` files — the code, CSS and SQL files are described in `FILE_MAP.md` instead.
**How to use it:** find your situation, open the file it points to. Nothing else needed.

*This file lists all 8 Markdown documents — 7 besides this one. The list is complete.*

---

## The documents at a glance

| # | File | Its one job | Open it when |
|---|---|---|---|
| 1 | `READTONAVIGATE.md` (this file) | The directory — which document answers which question | You're lost, or don't know where to look |
| 2 | `ARCHITECTURE.md` | Explains how the whole system works, in plain words — every PHP file, the database, the flows | You want to *understand* the project, or explain it to someone |
| 3 | `FILE_MAP.md` | One line per file, in folder order — every single file in the project | You see a filename and want to know what it is |
| 4 | `CONNECTIONS.md` | Which file loads which — all 70 `require` connections, as tables and diagrams | You're tracing a request or checking the wiring |
| 5 | `DEPLOY.md` | How to put the site on a computer with XAMPP, step by step, and open it at localhost | You downloaded this and want it running |
| 6 | `CHECKLIST.md` | How final each part is (the maturity board) + recipes for integrating incoming work | You're planning work, or bringing in a teammate's piece |
| 7 | `UPDATES.md` | The running log — numbered entries with the date, time and what was done | You want to know what changed, and when |
| 8 | `database/README.md` | Database import order, accounts, credentials, stock rules | You're setting up the `cost_db` database |

All of them live at the project root, except `database/README.md`, which sits in `database/`.

---

## Which one do I open? (by situation)

| Your situation | Read, in this order |
|---|---|
| "I just received / downloaded this project" | `ARCHITECTURE.md` → `FILE_MAP.md` |
| "I need it running on my computer, now" | `DEPLOY.md` → `database/README.md` (only if the database still needs importing) |
| "Something is broken / blank page" | `DEPLOY.md` §10 Troubleshooting → `ARCHITECTURE.md` §11 |
| "I made the landing page / theme CSS / contacts" (teammate) | `CHECKLIST.md` — the board first, then Recipe A / B / C → `FILE_MAP.md` |
| "I need to change the code" | `FILE_MAP.md` → `ARCHITECTURE.md` → `CONNECTIONS.md` |
| "I'm about to demo or submit" | `CHECKLIST.md` → `DEPLOY.md` §9 (verification) → `UPDATES.md` for the latest state |
| "What happened while I was away?" | `UPDATES.md` — the highest number is the most recent |

---

## How the documents relate

```
                     READTONAVIGATE.md   ← you are here
                              │
       ┌──────────────────────┼──────────────────────┐
       │                      │                      │
  UNDERSTAND               RUN IT                TRACK IT
       │                      │                      │
 ARCHITECTURE.md          DEPLOY.md            CHECKLIST.md
 FILE_MAP.md         database/README.md        UPDATES.md
 CONNECTIONS.md
```

- **Understand** — what it is and how it works. `ARCHITECTURE.md` first, `FILE_MAP.md` for individual files, `CONNECTIONS.md` for the exact wiring (deepest, last).
- **Run it** — getting it onto a machine and the database in.
- **Track it** — how final things are (`CHECKLIST.md`) and what changed when (`UPDATES.md`).

---

## Rules that keep the set healthy

| Rule | Why |
|---|---|
| All `.md` files return **403** in the browser — on purpose | They are for the team, blocked by the root `.htaccess`; read them in an editor |
| Every change gets a numbered entry in `UPDATES.md` — 1, 2, 3… with date, time and what was done | The history is written down once, in one place |
| `FILE_MAP.md` must match the folder exactly | It is that file's own promise — new file in, new line in |
| `CHECKLIST.md`'s board is updated when something becomes more (or less) final | It is the truth about status |
| A new `.md` file gets a row here | This directory is meant to be complete |

---

## The one-sentence version

> `ARCHITECTURE.md` to understand · `FILE_MAP.md` to find · `CONNECTIONS.md` to trace · `DEPLOY.md` to run · `CHECKLIST.md` to plan · `UPDATES.md` to catch up.

---

*Created 2026-11-27. This is the 8th and final piece of the documentation set — nothing else needs to be read first.*
