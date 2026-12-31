# Journal Test Extension

A small extension of the journal: a page with notes, the newest note above the list, and the notes beside every chat. It
also changes a word, a colour and the menu, and it disables Scripts. The journal's own tests install it.

Do you want to make an extension? Start with the guide,
[Developing extensions](../../../../docs/extension-development/README.md). Use this folder as an example beside it.

| To see how you | Look at |
|---|---|
| name everything the extension adds, and disable a domain | `src/TestExtensionDomain.php` |
| make a table, a record and an event | `database/migrations`, `src/Models/Note.php`, `src/Events/NoteCreated.php` |
| change something with a command | `src/Commands/CreateTestNote` |
| make a page with a list and a form | `src/Http/Pages/NotesIndexPage.php` |
| show what an empty page looks like once it is used | `src/Examples/NotesExample.php`, `tests/NotesExampleTest.php` |
| bring a tunnel of your own, with its sign-in | `src/Tunnels/Harbor.php` |
| keep a task from being done until something of yours is there | `src/Tasks/NoteBeforeDone.php` |
| refuse what an agent writes, and keep a list of the refusals | `src/Messages/NotesMessageGuard.php`, `src/Listeners/KeepRefusedMessage.php`, `src/Mcp/Tools/AddNoteTool.php` |
| read along with an agent on a page and in a tool | `src/Http/Pages/NotesAgentPage.php`, `resources/js/pages/test-notes/Agent.vue`, `src/Mcp/Tools/ReadAgentTool.php` |
| list what an agent asked that a user still has to answer | `src/Http/Pages/NotesAgentPage.php` |
| decide the order of the menu, its groups and what leaves it | `src/Http/NotesNavigation.php` |
| put rows of your own records in the menu, each with a number | `src/Http/NoteTitleSource.php` |
| send a page value with the signals that refresh it | `src/Http/Resolvers/WaitingCountReader.php` |
| do something after an event of the journal, and ask how far a plan is | `src/Listeners/CreateNoteOfPlan.php` |
| say what stops for good before the extension is switched off | `src/Support/NotesSwitchOffNotice.php` |
| add a step to the menu of a record of the journal | `src/Http/Menus` |
| start a chat with a new agent, in a project | `src/Commands/StartNotesChat` |
| give agents a tool, which starts a subagent | `src/Mcp/Tools/StartNotesReaderTool.php`, `src/Commands/StartNotesReader` |
| make a profile for agents | `src/Profiles/NotesProfile.php`, `src/Commands/AddNotesProfile` |
| write a plan for an agent, on the yes of the user who asks | `src/Commands/PlanNotesReading`, `src/Commands/ExtendNotesReading` |
| read where the tasks of an agent stand, why and what they wait for and when they ended | `src/Commands/NoteWaitingTasks` |
| stop an agent, for who may stop it | `src/Commands/StopNotesAgent` |
| say no, with a reason a user can read | `src/Exceptions/NotesRefused.php` |
| have your records wait for a user, beside those of the journal | `src/Support/WaitingNoteSource.php` |
| lead an owner through a setup after installing | `src/Setup/NotesSetup.php`, `src/Http/Pages/Setup` |
| draw something of your own above that list | `resources/js/components/notes/NewestNote.vue` |
| give every page a value | `sharedProps()` in `src/TestExtensionDomain.php` |
| replace a Vue file of the journal, and draw the journal's own inside it | `replaces/domain/Chat/resources/js/pages/chat/Chat.vue` |
| change a word of the journal | `lang/en/chat.php` |
| change a colour | `resources/css/journal.css` |
| test a command, a page, a listener and a tool | `tests` |
| play a recorded run again as a test | `tests/Stories/RecordedDayOfNotesTest.php` |

The journal tests in `tests/Http/Packages` that what the extension adds shows where it should.
