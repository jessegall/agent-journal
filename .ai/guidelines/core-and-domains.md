# Core or domain

- Core is what the journal cannot run without: the machinery every part stands on (the bus, actors and access, agents, sessions and starts, records and links, the engine, settings, pages), and anything that every other part needs. Core never imports a domain.
- A domain is a capability the journal can run without. Each of these holds, or it belongs in core:
  1. Removable: switched off or deleted, core and every other domain still boot and work; whoever uses it does so only through its exported surface, behind a contract with an answer for when it is off.
  2. One way in: it depends only on core and on other domains' exported commands, events, contracts and values.
  3. Whole: it owns its subject end to end in its own folder (models, migrations, commands, events, pages, tools, texts, frontend and tests), and nothing of that subject lives outside it.
- An expansion pack is always a domain. A thing that every request, actor or domain needs (users and their access are the example) is core, however self-contained it looks.
- A domain uses another domain's exported commands, events, contracts and values freely, and a state may listen to any exported event and answer it with exported commands.
- Not exported does not mean private: it may simply not be exported yet. Never build a workaround around a missing export. If the thing belongs to that domain's public surface, add it to the exports; if it is an internal shared only inside the domain, use an exported way instead.
