# No dead code, and every command has a way in

- Code that nothing in the running journal reaches is dead, even when a test reaches it. Delete it together with the tests that only test it. A test never keeps code alive.
- Do not write a class ahead of its caller: write the caller in the same change.
- A command is reached only when a route's controller, an MCP tool, a listener, a state or another handler dispatches it. Never write a command without its way in. A command nothing dispatches gets an MCP tool or is removed, and that choice is the user's.
- A frontend type the Vue code names, and a class a doc comment names, count as used.
- A fixture module under `tests/Fixtures/Modules` is a domain of its own: it throws its own refusal (`NoteRefused`, `EntryRefused`), never a class from outside its module.

`php tools/refactoring/dead-code.php` lists the commands nothing dispatches and the dead classes. It follows every class name, doc comment name and frontend type name from what the framework reaches on its own. `--delete` removes the dead classes but never a command.
