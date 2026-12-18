# No dead code, and every command has a way in

- Code that nothing in the running journal reaches is dead, even when a test reaches it. Delete it together with the tests that only test it. A test never keeps code alive.
- Do not write a class ahead of its caller: write the caller in the same change.
- A command is reached only when a route's controller, an MCP tool, a listener, a state or another handler dispatches it. Never write a command without its way in. A command nothing dispatches gets an MCP tool when an agent has a use for it, and is removed otherwise; write down which (see "Decisions and agreements are written down").
- A frontend type the Vue code names, and a class a doc comment names, count as used, and so does every method of a
  domain's API: an API is a public way in for other domains, so a method nothing calls yet is not dead.
- A fixture module under `tests/Fixtures/Modules` is a domain of its own: it throws its own refusal (`NoteRefused`, `EntryRefused`), never a class from outside its module.

`DeadCodeValidator` lists the dead classes and the commands nothing dispatches. It follows every class name, doc comment name and frontend type name from what the framework reaches on its own. `php tools/refactor remove-dead-classes --apply` deletes the dead classes but never a command.
