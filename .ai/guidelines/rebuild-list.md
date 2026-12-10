# The rebuild: every part is rewritten on the engine, one at a time

The journal is being rewritten from scratch, part by part, on the new engine (`app/Engine`), by the Domain blueprint
(journal doc 281). Doc 282 is the first worked domain (Inboxes).

- Every class of the old code carries `@deprecated` in its doc comment (page data resolvers aside). New code never uses
  a file marked `@deprecated`.
- A part is rebuilt by first deleting its old code outright (classes, tables, routes, tools, tests), then writing its
  new domain in `domain/<Name>` from scratch. Nothing is copied or adapted from the old; what used it stays broken
  until it is rebuilt in turn.
- Work only on the part under Doing, unless the owner names another.
- Write a part's own document first, the way doc 282 is written, then build it: the owner said to build every part
  one after another, each whole and at its bare minimum (owner 69347, 69349).
- When a part is done, move it to Done and the next one the owner picks to Doing, in the same change.

## Doing

- **Frontend**: the rebuilt pages wired back onto the component library and its style, reusing the refactored page
  objects, data and layouts (owner 69494, 69498).

## To do

Engine parts, which the new domains stand on:

- **Bus**: `app/Engine/Bus` replaces `app/Bus` (marked `@deprecated`).
- **Domains**: `app/Engine/Domains` (the `Domain` contract, `RootModel`, `ChildModel`) replaces `app/Domains`.
- **Models**: the model bases in `app/Models` and the resolvers in `app/Resolvers`, replaced by the engine's model bases,
  scopes and domain classes.

Core subjects, each becoming a domain or an engine part when it is rebuilt:

- **Drivers**, what is left: the terminal installation on a user's machine.
- **Http**, **Console**, **Data**, **Providers** and **Support**: the pages, console commands, values, providers and
  helpers of the parts above, rebuilt with the part they serve.

## Not rebuilt

- **Problems** and **Reporting** (owner 69351, 69353): deleted outright.
- **Sequences**, **Sharing** and **Assignments** (owner 69414): not ported for now; handled later.

## Done

- **Integrations** (doc 314): GitHub accounts connected by a one-time code and repositories cloned into projects, with
  **Secrets** (`app/Engine/Secrets`) as the engine part that seals a token in the credentials container.
- **Terminal drivers** (doc 313): `claude.terminal` and `codex.terminal`, each image trusting the run's working folder.
- **Profiles** (doc 290), **Skills** (doc 291), **Reminders** (doc 292) and **Comments** (doc 294).
- **Records** (doc 293): an engine part, `app/Engine/Records`.
- **Projects** (doc 295), **Notifications** (doc 296) and **Chat** (doc 302): domains.
- **Drivers** (doc 297, report 951): the engine contract and registry, the Docker launcher (doc 300) and **Accounts**
  (doc 301); Claude stream-json and hooks, Codex app-server and exec, proven live in the dev stack.
- **Search** (doc 298), **Sessions** (doc 299), **Settings** (doc 303), **Hooks** (doc 305) and **Shell** with its
  processes (doc 306): engine parts.
- **Setups** (doc 304): plain app pages that make the first user.
- **States** (doc 307): the state machine, an engine part; **Scripts** (doc 308): the syntax unchanged, each script run
  by every agent's Scripts root state.
- **Sign-in**: a plain HTTP route on Laravel's default login, the signed-in user as the current actor (owner 69414).
- **Mcp**: `app/Mcp`, the server and the `CommandTool` base.

- **Tasks** (doc 284), **Plans** (doc 285, with the listener that drops a deleted task), **Rules** (doc 286),
  **Memory** (doc 287), **Questions** (doc 288) and **Documents** (doc 289).

- **Actors**: the engine's `Actor` contract and stand-in, and the Actors domain (create).
- **Inboxes** (doc 282): inboxes, members, messages, readers and uploads, with their pages and MCP tools.
- **Agents** (doc 283): the named, numbered profile of an actor, with its pages and MCP tools.
- **Pages and MCP**: `app/Http` (a list page layout drawn by the Vue `ListPageLayout`) and `app/Mcp` (`CommandTool`,
  `JournalServer`), built new because the old machinery reaches the old app whole; not engine (owner 69402).
- **Old code contained**: every old class of `app` in `app/Deprecated` (owner 69402).
- **Reflection**: moved whole to `app/Engine/Reflection` as an engine part (owner 69365).
- **Docker**: moved whole to `app/Engine/Docker` as an engine part (owner 69321).
- **Blueprint**: doc 281 (Domain blueprint) and doc 282 (Inboxes), written and agreed with the owner.
