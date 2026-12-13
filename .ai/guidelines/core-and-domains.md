# Core or domain

- Core is what the journal cannot run without: the machinery every part stands on (the bus, actors and access, agents, sessions and starts, records and links, the engine, settings, pages). Core never points to a domain: no core file names a domain's class.
- Core never names a domain built on other domains, not even in a comment, a string or an example: the words come from each domain's `dependencies()`, never a written list, and memory, rule, actor, agent, instruction, message, script, document, terminal and project stay core words (`CoreDomainWordValidator`).
- The domains everything else is built from are core domains and live in `domain/Core/<Name>`, namespace `Domain\Core\<Name>`: Actors, Agents and Inboxes. A core domain may require only core domains (`CoreDomainRequirementValidator`); every other domain lives in `domain/<Name>`, even one that requires nothing.
- A domain is a capability the journal can run without. Each of these holds, or it belongs in core:
  1. Removable: switched off or deleted, core and every domain that does not require it still boot and work; a domain that requires it goes off with it.
  2. One way in: it depends only on core and on the domains it declares as required in `dependencies()`.
  A domain uses no class of a domain its `dependencies()` do not require, directly or through a domain it requires (`DomainRequirementValidator`).
  3. Whole: it owns its subject end to end in its own folder (models, migrations, commands, events, pages, tools, texts, frontend and tests), and nothing of that subject lives outside it.
- An expansion pack is always a domain. Core is the machinery only: a subject many domains require, such as the inboxes and their messages, is still a domain, which those domains require in `dependencies()`.
- A domain may use any class of a domain it requires, and a state may listen to any event of one and answer it with its commands. There is no export list: what a domain may use is decided by its `dependencies()`.
- A domain requires another one when it cannot do its work without it: a model, a command, a state or a page of its own navigation
  uses it. When only extras use it, such as a page beside another domain's page, a listener, a card or a tool, it is optional
  (`RequiredDomainUseValidator`).
