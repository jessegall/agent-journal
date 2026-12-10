# The rebuild: every part is rewritten on the engine, one at a time

The journal is being rewritten from scratch, part by part, on the new engine (`app/Engine`), by the Domain blueprint
(journal doc 281). Each part is rebuilt as a domain in `domain/<Name>` beside its old code, which stays where it is,
marked `@deprecated`, until nothing uses it and it is deleted. Doc 282 is the first worked domain (Inboxes).

- Work only on the part under Doing, unless the owner names another.
- Write a part's own document first, the way doc 282 is written, and build nothing before the owner says to start.
- Nothing new uses `@deprecated` code. When a part is done, move it to Done and the next one the owner picks to Doing.
- Keep this list current in the same change that starts or finishes a part.

## Doing

- **Inboxes** (with messages, members, readers and uploads), replacing `app/Inboxes` and `app/Messages`: doc 282.

## To do

Engine parts, which the new domains stand on:

- **Bus**: `app/Engine/Bus` replaces `app/Bus` (marked `@deprecated`).
- **Domains**: `app/Engine/Domains` (the `Domain` contract, `RootModel`, `ChildModel`) replaces `app/Domains`.
- **Models**: the model bases in `app/Models` and the resolvers in `app/Resolvers`, replaced by the engine's model bases,
  scopes and domain classes.

Core subjects, each becoming a domain or an engine part when it is rebuilt:

- **Access** (users, sign-in), **Accounts**, **Actors**, **Agents**, **Assignments**, **Docker**, **Drivers**,
  **Installation**, **Mcp**, **Notifications**, **Processes**, **Projects**, **Records**, **Search**, **Sessions**,
  **Settings**, **Setups**, **Sharing**, **Shell**, **Skills**, **States**.
- **Http**, **Console**, **Data**, **Providers** and **Support**: the pages, console commands, values, providers and
  helpers of the parts above, rebuilt with the part they serve.

Domains:

- **Chat**, **Comments**, **Documents**, **Integrations**, **Memory**, **Plans**, **Problems**, **Profiles**,
  **Questions**, **Reminders**, **Reporting**, **Rules**, **Scripts**, **Sequences**, **Tasks**.

## Done

- **Blueprint**: doc 281 (Domain blueprint) and doc 282 (Inboxes), written and agreed with the owner.
