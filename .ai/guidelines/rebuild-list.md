# The rebuild: every part is rewritten on the engine, one at a time

The journal is being rewritten from scratch, part by part, on the new engine (`app/Engine`), by the Domain blueprint
(journal doc 281). Doc 282 is the first worked domain (Inboxes).

- Every class of the old code carries `@deprecated` in its doc comment (page data resolvers aside). New code never uses
  a file marked `@deprecated`.
- A part is rebuilt by first deleting its old code outright (classes, tables, routes, tools, tests), then writing its
  new domain in `domain/<Name>` from scratch. Nothing is copied or adapted from the old; what used it stays broken
  until it is rebuilt in turn.
- Work only on the part under Doing, unless the owner names another.
- Write a part's own document first, the way doc 282 is written, and build nothing before the owner says to start.
- When a part is done, move it to Done and the next one the owner picks to Doing, in the same change.

## Doing

- **Actors**, the root the inboxes stand on: the engine's `Actor` interface (`getKey()`), a stand-in that gives an
  actor a random UUID for now, and a very small Actors domain that only creates an actor (doc 281).
- **Inboxes** (with messages, members, readers and uploads), replacing `app/Inboxes` and `app/Messages`: doc 282.

## To do

Engine parts, which the new domains stand on:

- **Bus**: `app/Engine/Bus` replaces `app/Bus` (marked `@deprecated`).
- **Domains**: `app/Engine/Domains` (the `Domain` contract, `RootModel`, `ChildModel`) replaces `app/Domains`.
- **Models**: the model bases in `app/Models` and the resolvers in `app/Resolvers`, replaced by the engine's model bases,
  scopes and domain classes.

Core subjects, each becoming a domain or an engine part when it is rebuilt:

- **Access** (users, sign-in), **Accounts**, **Agents**, **Assignments**, **Drivers**,
  **Installation**, **Mcp**, **Notifications**, **Processes**, **Projects**, **Records**, **Search**, **Sessions**,
  **Settings**, **Setups**, **Sharing**, **Shell**, **Skills**, **States**.
- **Http**, **Console**, **Data**, **Providers** and **Support**: the pages, console commands, values, providers and
  helpers of the parts above, rebuilt with the part they serve.

Domains:

- **Chat**, **Comments**, **Documents**, **Integrations**, **Memory**, **Plans**, **Profiles**,
  **Questions**, **Reminders**, **Rules**, **Scripts**, **Sequences**, **Tasks**.

## Not rebuilt

- **Problems** and **Reporting** (owner 69351, 69353): deleted outright.

## Done

- **Docker**: moved whole to `app/Engine/Docker` as an engine part (owner 69321).
- **Blueprint**: doc 281 (Domain blueprint) and doc 282 (Inboxes), written and agreed with the owner.
