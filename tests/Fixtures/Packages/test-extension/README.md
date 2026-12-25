# Journal Test Extension

A small extension of the journal: a page with notes, the newest note above the list, and the notes beside every chat. It
also changes a word and a colour, and it disables Scripts. The journal's own tests install it.

Do you want to make an extension? Start with the guide,
[Developing extensions](../../../../docs/extension-development/README.md). Use this folder as an example beside it.

| To see how you | Look at |
|---|---|
| name everything the extension adds, and disable a domain | `src/TestExtensionDomain.php` |
| make a table, a record and an event | `database/migrations`, `src/Models/Note.php`, `src/Events/NoteCreated.php` |
| change something with a command | `src/Commands/CreateTestNote` |
| make a page with a list and a form | `src/Http/Pages/NotesIndexPage.php` |
| bring a tunnel of your own, with its sign-in | `src/Tunnels/Harbor.php` |
| draw something of your own above that list | `resources/js/components/NewestNote.vue` |
| give every page a value | `sharedProps()` in `src/TestExtensionDomain.php` |
| replace a Vue file of the journal, and draw the journal's own inside it | `replaces/domain/Chat/resources/js/pages/chat/Chat.vue` |
| change a word of the journal | `lang/en/chat.php` |
| change a colour | `resources/css/journal.css` |

Its tests are in `tests/Http/Packages` of the journal. An extension of your own has them in its
own folder `tests`.
