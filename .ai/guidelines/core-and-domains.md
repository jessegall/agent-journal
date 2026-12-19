# Core or domain

- Core is what the journal cannot run without: the machinery every part stands on (the bus, actors and access, agents, sessions and starts, records and links, the engine, settings, pages). Core never points to a domain: no core file names a domain's class.
- Core never names a domain built on other domains, not even in a comment, a string or an example: the words come from each domain's `dependencies()`, never a written list, and memory, rule, actor, agent, instruction, message, script, document, terminal, project and skill stay core words; a skill is a word of every program the journal runs, which reads SKILL.md files (`CoreDomainWordValidator`).
- Core holds nothing of a domain either: no folder or request header named after it, no value of it that every page is
  sent, no file of the shell made for it. The domain adds that from its own class (`CoreDomainNameValidator`).
- What is specific to a domain lives in that domain, its contracts included: the interfaces others fill in, their values,
  enums, registries, exceptions and texts. The owner is whoever reads what is supplied, never who supplies it: a contract
  only one domain reads belongs to that domain, however many others implement it. For every contract in core or the app,
  ask who reads it:
  1. Core itself, such as its pages, menus, command bus or search, and it works with no particular domain present? It
     stays in core.
  2. One domain? It moves into that domain's own `Contracts`. Kept in core it leaks the domain, also when its name stands
     nowhere: the dependency is still there, only hidden from `dependencies()` and from every rule that reads it.
  3. Several domains? It belongs to the domain they are all built on whose subject it is.
  `SingleDomainUseValidator` lists each contract of the app whose one reader in the end is a domain, while the app itself
  neither reads nor fills it in, and each class, text and shared component of the app that only one domain uses and that is
  named after it. A general part with one user today stays in core.
- A service of another module is injected as an interface, never as its class: the interface stands in the `Contracts`
  folder of the module that owns the class, has the same name and holds only the methods other modules call. Core binds
  it in the `$bindings` of its service provider, a domain with `#[Bind(...)]` on the interface. `php tools/refactor
  extract-contracts <Class> <Contract> --apply` writes it and names it wherever the class was a type. Inside its own
  namespace, and in its tests, a class is named itself; a value, such as a Dto or a Resource, needs no interface. The
  judge's rule `concrete-cross-module-dependency` finds what was missed.
- A domain that fills in another domain's contract names that domain in `dependencies()`, required or optional, like any
  other use of it. For an optional owner a class of its own marked `#[RequiresOptionalDomain]` fills it in, never the
  domain class.
- Dependencies only point down: a domain the owner is built on, such as a core domain, never fills in the owner's contract
  and knows nothing of the owner. What the owner needs to say about a lower domain it says itself: Chat writes how the
  tools of Inboxes show in a chat, and Inboxes holds no word about it.
- The owner asks nothing of a domain that does not name it: without its input the owner uses a default, never an error.
  Switched off, the owner takes its contracts, and all that was supplied for them, away with it.
- The domains everything else is built from are core domains and live in `domain/Core/<Name>`, namespace `Domain\Core\<Name>`: Agents and Inboxes. Actors are no domain: the actor record and its contracts are core, in `app/Engine/Actors`, as everything that acts implements them. A core domain may require only core domains (`CoreDomainRequirementValidator`); every other domain lives in `domain/<Name>`, even one that requires nothing.
- A domain is a capability the journal can run without. Each of these holds, or it belongs in core:
  1. Removable: switched off or deleted, core and every domain that does not require it still boot and work; a domain that requires it goes off with it.
  2. One way in: it depends only on core and on the domains it declares as required in `dependencies()`.
  A domain uses no class of a domain its own `dependencies()` do not name (`DomainRequirementValidator`).
  An optional domain is used only by a class marked `#[RequiresOptionalDomain]` for it, such as a listener or a handler.
  A model holds an id only of a record of its own domain, the engine, a core domain or a domain its domain lists as
  required, never optional, in a column, a property, a command or an event: holding the id is crossing the boundary as
  much as naming the class (`DomainRequirementValidator` reads every id property and column). Every id it may hold has
  its relation declared, so the generated relation API reads and sets it: `BelongsToOneActor` for `actor_id`, a
  belongsTo named after the column for any other (`IdRelationValidator`, `php tools/refactor id-relations
  relation-api --apply`).
- An id a model may not hold is untangled by hand, never by loosening the rule. Check these questions in order and
  stop at the first yes: does the link belong the other way around, so the domain that owns the subject keeps it? Does a
  plain refactor remove it? Otherwise build an abstraction: a contract the needed side owns and the other domain fills
  in, as `RecordCard` for chat cards.
  A record of a core domain therefore never keeps the id of a record of another domain, and the engine none but a core
  domain's, which always runs; an engine contract a domain fills in may name the id it declares. The domain that owns the subject keeps the link: projects carry
  their agents, so the agents table holds no project and no folder, and the chat that starts an agent in a project raises
  `ChatStartedInProject` for the Projects domain to act on.
- A core domain always runs, so a domain lists it under `required` in `dependencies()`, never `optional`, and no class is
  marked `#[RequiresOptionalDomain]` for it (`OptionalCoreDomainValidator`, `php tools/refactor core-domains-required
  --apply`).
- The domains' dependencies, required and optional alike, form no cycle: two domains never name each other. What one does
  with the other moves into the domain that owns the subject, as Projects docks its own cards in the chat through
  the contract `ChatApi` (`DomainCycleValidator`).
- Chat names no optional domain. A domain that shows something in a chat names Chat as its own optional domain and
  docks its cards, writes its marks, adds its child screens and starts chats through the contract `ChatApi`; Chat docks only what the
  engine owns, such as a process.
- A domain dispatches only its own commands and raises only its own events, and an engine part only its own. It reaches
  another domain only through that domain's API, whose methods dispatch that domain's own commands and give back their
  result, never the command (`ApiCommandValidator`); it never builds another domain's command or event itself
  (`ForeignMessageValidator`). The one exception is a state: it may yield a command of a domain its own domain requires.
  It throws only its own refusals, never another domain's exception: a refusal says what is wrong in its own domain's
  words (`ForeignMessageValidator`).
  It learns what happened in another domain only by listening to that domain's events.
- A command that makes one thing of records of several domains is marked `#[Atomic]`: every command dispatched while its
  handler runs, also inside another domain's API, runs at once in the same transaction and gives back its result, so the
  handler calls the APIs plainly. Their events and jobs go out once, after the whole commit.
  3. Whole: it owns its subject end to end in its own folder (models, migrations, commands, events, pages, tools, texts, frontend and tests), and nothing of that subject lives outside it.
- An expansion pack is always a domain. Core is the machinery only: a subject many domains require, such as the inboxes and their messages, is still a domain, which those domains require in `dependencies()`.
- A domain names each domain it uses itself in `dependencies()`, also when another one it requires brings it along
  (`DomainRequirementValidator`).
- What a domain may use of one it names is what that domain offers: its API, its events to listen to, its contracts to fill
  in, the values its API takes and gives back with the contracts and filters that name them, and the layout a child page
  extends. Its helpers, its commands, its statuses and the records below a record are its own: ask its API, or let it do the
  work. A record of a domain it requires is linked by its id and a declared relation; a record of any other domain is not held at all (`ForeignUseValidator`). A state may listen to any
  event of a domain it requires and answer it with that domain's commands.
- A domain receives and uses the objects a domain it names offers, but never makes one: no `new`, `create`, `from`,
  `builder` or other maker of another domain's class. A domain's API therefore takes plain values (texts, numbers,
  enums, ids, the engine's values) and builds its own Data inside; no API method takes a Data of its own domain. A state
  may make the Data of a command it yields, and a resolver may fill a page prop in the shape another domain's component
  takes, and a class that fills in another domain's contract makes the values that contract gives back
  (`ForeignCreationValidator`, `php tools/refactor api-plain-values --apply`).
- A domain requires another one when it cannot do its work without it: a model, a command, a state or a page of its own navigation
  uses it. When only extras use it, such as a page beside another domain's page, a listener, a card or a tool, it is optional
  (`RequiredDomainUseValidator`).
