# The rebuild: every part is rewritten on the engine, one at a time

The journal is being rewritten from scratch, part by part, on the new engine (`app/Engine`), by the rules of
the domain development guideline. The Inboxes domain is the first worked domain.

- Every class of the old code carries `@deprecated` in its doc comment (page data resolvers aside). New code never uses
  a file marked `@deprecated`.
- A part is rebuilt by first deleting its old code outright (classes, tables, routes, tools, tests), then writing its
  new domain in `domain/<Name>` from scratch. Nothing is copied or adapted from the old; what used it stays broken
  until it is rebuilt in turn.
- Work only on the part under Doing, unless the owner names another.
- Build every part one after another, each whole and at its bare minimum.
- When a part is done, move it to Done and the next one the owner picks to Doing, in the same change.

## Doing

- **Frontend**: the rebuilt pages wired back onto the component library and its style, reusing the refactored page
  objects, data and layouts.

## To do

Nothing waits: the old code is deleted, and what the owner picks next goes under Doing.

## Not rebuilt

- **Problems** and **Reporting**: deleted outright.
- **Sequences**, **Sharing** and **Assignments**: not ported for now; handled later.

## Done

- **Old code deleted**: `app/Deprecated`, the old tests, tables, suites, seeders and the rules and tools that
  judged only old concepts; the engine's bus, domains and model bases replaced `app/Bus`, `app/Domains` and the old
  model bases, and the architecture walk and test helpers live in `tests/Support`.
- **Installer**: the one-line install, updates, linking a project folder, the terminal on
  the user's machine (the Terminals domain) and the first setup's accounts step.

- **Integrations**: GitHub accounts connected by a one-time code and repositories cloned into projects, with
  **Secrets** (`app/Engine/Secrets`) as the engine part that seals a token in the credentials container.
- **Terminal drivers**: `claude.terminal` and `codex.terminal`, each image trusting the run's working folder.
- **Profiles**, **Skills**, **Reminders** and **Comments**.
- **Records**: an engine part, `app/Engine/Records`.
- **Projects**, **Notifications** and **Chat**: domains.
- **Drivers**: the engine contract and registry, the Docker launcher and **Accounts**; Claude stream-json and hooks, Codex app-server and exec, proven live in the dev stack.
- **Search**, **Sessions**, **Settings**, **Hooks** and **Shell** with its
  processes: engine parts.
- **Setups**: plain app pages that make the first user.
- **States**: the state machine, an engine part; **Scripts**: a language of its own, run by the
  Scripts root state of every actor in the scope the script names, a user as well as an agent.
- **Sign-in**: a plain HTTP route on Laravel's default login, the signed-in user as the current actor.
- **Mcp**: `app/Mcp`, the server and the `CommandTool` base.

- **Tasks**, **Plans** (with the listener that drops a deleted task), **Rules**,
  **Memory**, **Questions** and **Documents**.

- **Actors**: the engine's `Actor` contract and stand-in, and the Actors domain (create).
- **Inboxes**: inboxes, members, messages, readers and uploads, with their pages and MCP tools.
- **Agents**: the named, numbered profile of an actor, with its pages and MCP tools.
- **Pages and MCP**: `app/Http` (a list page layout drawn by the Vue `ListPageLayout`) and `app/Mcp` (`CommandTool`,
  `JournalServer`), built new because the old machinery reaches the old app whole; not engine.
- **Old code contained**: every old class of `app` in `app/Deprecated`.
- **Reflection**: moved whole to `app/Engine/Reflection` as an engine part.
- **Docker**: moved whole to `app/Engine/Docker` as an engine part.
- **Blueprint**: the domain rules and the Inboxes domain as their worked example, agreed with the owner.
