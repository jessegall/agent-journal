# Core or domain

- Core is what the journal cannot run without: the machinery every part stands on (the bus, actors and access, agents, sessions and starts, records and links, the engine, settings, pages). Core never points to a domain: no core file names a domain's class.
- Core never names a domain built on other domains, not even in a comment, a string or an example: the words come from each domain's `dependencies()`, never a written list, and memory, rule, actor, agent, instruction, message, script, document, terminal, project and skill stay core words; a skill is a word of every program the journal runs, which reads SKILL.md files (`CoreDomainWordValidator`).
- The domains everything else is built from are core domains and live in `domain/Core/<Name>`, namespace `Domain\Core\<Name>`: Actors, Agents and Inboxes. A core domain may require only core domains (`CoreDomainRequirementValidator`); every other domain lives in `domain/<Name>`, even one that requires nothing.
- A domain is a capability the journal can run without. Each of these holds, or it belongs in core:
  1. Removable: switched off or deleted, core and every domain that does not require it still boot and work; a domain that requires it goes off with it.
  2. One way in: it depends only on core and on the domains it declares as required in `dependencies()`.
  A domain uses no class of a domain its `dependencies()` do not require, directly or through a domain it requires (`DomainRequirementValidator`).
  It holds no id of such a domain's records either, in a column, a property, a command or an event: holding the id is
  crossing the boundary as much as naming the class (`DomainRequirementValidator` reads every id property and column).
  A record of a core domain therefore never keeps the id of a record of another domain, and the engine none but a core
  domain's, which always runs; an engine contract a domain fills in may name the id it declares. The domain that owns the subject keeps the link: projects carry
  their agents, so the agents table holds no project and no folder, and the chat that starts an agent in a project raises
  `ChatStartedInProject` for the Projects domain to act on.
- A core domain always runs, so a domain lists it under `required` in `dependencies()`, never `optional`, and no class is
  marked `#[RequiresOptionalDomain]` for it (`OptionalCoreDomainValidator`, `php tools/refactor core-domains-required
  --apply`).
- The domains' dependencies, required and optional alike, form no cycle: two domains never name each other. What one does
  with the other moves into the domain that owns the subject, as Projects docks its own cards in the chat through
  `ChatApi` (`DomainCycleValidator`).
- A domain dispatches only its own commands and raises only its own events, and an engine part only its own. It reaches
  another domain only through that domain's API, whose methods dispatch that domain's own commands or, for a write inside
  the caller's own transaction, build one for the caller to yield in its batch (`ActorsApi::createActorCommand(...)`); it
  never builds another domain's command or event itself (`ForeignMessageValidator`, `php tools/refactor api-commands
  --apply`). It learns what happened in another domain only by listening to that domain's events.
  3. Whole: it owns its subject end to end in its own folder (models, migrations, commands, events, pages, tools, texts, frontend and tests), and nothing of that subject lives outside it.
- An expansion pack is always a domain. Core is the machinery only: a subject many domains require, such as the inboxes and their messages, is still a domain, which those domains require in `dependencies()`.
- A domain may use any class of a domain it requires, and a state may listen to any event of one and answer it with its commands. There is no export list: what a domain may use is decided by its `dependencies()`.
- A domain requires another one when it cannot do its work without it: a model, a command, a state or a page of its own navigation
  uses it. When only extras use it, such as a page beside another domain's page, a listener, a card or a tool, it is optional
  (`RequiredDomainUseValidator`).
