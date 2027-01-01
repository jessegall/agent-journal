# What an extension can do

Everything a domain of the journal can do, your extension can do as well. This page is the map: what you want, what you
write, and where the journal does it itself, so you can read a real example.

## Add something

| You want | You write | Example in the journal |
|---|---|---|
| A table and its records | a migration and a model | `domain/Notes/src/Models/Note.php` |
| An action that changes something | a command with its handler | `domain/Notes/src/Commands/UpdateNote` |
| A page with a list | a class on `ListPageLayout` | `domain/Notes/src/Http/Pages/NotesIndexPage.php` |
| A page about one record | a page beside the list | `domain/Notes/src/Http/Pages/NoteShowPage.php` |
| A place in the menu at the left | a `NavigationItem` in `navigation()` | `domain/Notes/src/NotesDomain.php` |
| Rows of your own records in that menu, each with a number | a `NavigationRowSource`: [Rows of your own records](domain-class.md#rows-of-your-own-records) | `tests/Fixtures/Packages/test-extension/src/Http/NoteTitleSource.php` |
| A number behind a page of yours in that menu | a `NavigationCountSource`: [A number behind a page](domain-class.md#a-number-behind-a-page) | `tests/Fixtures/Packages/test-extension/src/Http/NoteCounter.php` |
| A page only some users get | a `PageVisibility`: [Who sees a page](domain-class.md#who-sees-a-page) | `tests/Fixtures/Packages/test-extension/src/Http/NotesVisibility.php` |
| A page drawn by your own Vue file | a page class and a file in `resources/js/pages` | `domain/Chat/src/Http/Pages/ChatNewPage.php` |
| A tab beside a chat, a project or a profile | a page with `#[ChildScreen]` | `domain/Documents/src/Http/Pages/ChatDocumentsPage.php` |
| A floating card in a chat | a class with `#[ChildCard]` | `domain/Integrations/src/Http/Cards/IntegrationsCard.php` |
| An example of an empty page | a class on `ListPageExample` with `#[ExampleOf]` | `domain/Plans/src/Examples/PlansExample.php` |
| An item in the menu of a record | a `MenuExtension` with `#[ExtendsMenu]` | `domain/Comments/src/Http/Menus/CommentMenuExtension.php` |
| Something in the line under the title of a record | a `TitleExtension` with a Vue file | `domain/Tags/src/Http/TagLineExtension.php` |
| A filter in the lists of other domains | a `ListFilterExtension` | `domain/Tags/src/Http/TagFilterExtension.php` |
| A setting | a `SettingDeclaration` in `settings()` | `domain/Memory/src/MemoryDomain.php` |
| Steps an owner goes through after the install | a `SetupSource`: [A setup of its own](setup.md) | `tests/Fixtures/Packages/test-extension/src/Setup/NotesSetup.php` |
| A tool for agents | a class on `CommandTool`, `IndexTool` or `JournalTool` | `domain/Notes/src/Mcp/Tools` |
| How your part works, for every agent | a Markdown file in `resources/instructions`, or a skill in `resources/skills` | `domain/Tags/resources/instructions/tags.md` |
| A page in Help | a Markdown file in `resources/help` | `domain/Automation/resources/help/checks.md` |
| Something an agent knows from its start | an `OverviewSection` | `domain/Notes/src/Overview/NoteOverviewSection.php` |
| Behaviour that steers an agent | a state: [Drive an agent](states.md) | `domain/Skills/src/States/ReadSkillsState.php` |
| Work that agents are offered and held to | a `GoalSource`: [Give agents goals](goals.md) | `tests/Fixtures/Packages/test-library/domain/Loans/src/Support/LoanGoalSource.php` |
| Work that runs every so many minutes | a job with `#[RunEvery]` | `domain/Automation/src/Jobs/StartDueAutomations.php` |
| A reaction to something in another domain | a listener in `listeners()` | `domain/Chat/src/ChatDomain.php` |

## Change what is there

| You want | You write |
|---|---|
| Other words | a file in `lang/en` with the same name as the journal's, with only the words that change |
| Other colours | `resources/css/journal.css` |
| Another Vue file for a page, a part of it or the frame | a file at the same path under `replaces/` |
| Another page at an address of the journal | a page of your own with the same `#[Route]`, and the journal's in `disables:` |
| A domain, page, tool, listener or card gone | its class in `disables:` of `#[Registers]` |
| The menu at the left: its order, its groups and what leaves it | a `NavigationExtension`: [Change the menu](domain-class.md#change-the-menu) |

## Work with other domains

A domain opens a small front door for others: the classes in its `Contracts` folder, and its events.

| You want | You use | Example |
|---|---|---|
| Read records of another domain | its Api | `Domain\Core\Inboxes\Contracts\InboxesApi` |
| Have another domain do something | its Api, too | `InboxesApi::send()` |
| Know how far plans are, and which tasks they have | `PlansApi` with `PlanStandings`: [More than the record itself](other-domains.md#more-than-the-record-itself) | `tests/Fixtures/Packages/test-extension/src/Listeners/CreateNoteOfPlan.php` |
| Start a chat with a new agent, in a project | `ChatApi::createChat()`: [Start a chat](other-domains.md#start-a-chat-with-a-new-agent) | `tests/Fixtures/Packages/test-extension/src/Commands/StartNotesChat` |
| Make a profile for agents | `ProfilesApi::create()` with a `NewProfile`: [Make a profile](other-domains.md#make-a-profile-for-agents) | `tests/Fixtures/Packages/test-extension/src/Profiles/NotesProfile.php` |
| Have an agent start a subagent | `DelegationApi::dispatchAgent()`: [Start a subagent](other-domains.md#have-an-agent-start-a-subagent) | `tests/Fixtures/Packages/test-extension/src/Mcp/Tools/StartNotesReaderTool.php` |
| Know what waits for a user, in every domain at once | `WaitingRecordReader`: [What waits for a user](other-domains.md#what-waits-for-a-user) | `tests/Fixtures/Packages/test-extension/src/Http/Resolvers/WaitingCountReader.php` |
| Add to a list another domain shows | a class with the interface that domain names, in `extensions:` | `Domain\Chat\Contracts\ComposerInsertion` |
| Let others add to yours | an interface of your own, read with `Journal::extensions()` | `domain/Chat/src/Support/RecordCardRegistry.php` |

## What an extension cannot do

- **Change the PHP of the journal in place.** There is no way to replace one method of a class of another domain. You
  disable the page, tool or listener and add your own.
- **Disable Agents or Inboxes for good.** They always run: every other domain stands on them.
- **Change words inside a Vue file of the journal** with a text file. Those words are written into the frontend when the
  journal itself is built. Replace the Vue file instead.
- **Replace screens or colours when it is installed from a link.** `replaces/` and `resources/css/journal.css` work only
  in [a copy of the journal](install-and-update.md#install-a-copy-of-the-journal).
