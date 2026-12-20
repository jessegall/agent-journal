# A pushed migration is never touched again

A server remembers each migration by its file name and never runs it twice. A change in a migration that was pushed
therefore never reaches a server that has run it: its tables stay as they were, and the code that expects the change
fails there, while every new installation and every test passes.

- Never edit, rename, split, join or delete a migration that was pushed. This holds for a column type, a default, a null,
  an index and a key, and also when a rule, a tool or a clean-up asks for it.
- Every change of a table is a new migration, with a date after the newest one.
- A new migration expects both kinds of database: one that was just installed and one with rows in it. It fills or
  corrects the rows that are there before it asks more of a column.
- A pushed migration may move to another folder with its name and its code as they are.
- The namespaces and class names in it follow a rename only when it would no longer run without it.
- A migration that lets texts that were stored as blank be null extends `BlankTextMigration`.
- `ShippedMigrationValidator` checks each migration against `tests/Architecture/shipped-migrations.txt`, the list of all that
  were shipped. Add a new one to it right before its commit, with `php tools/refactor list-migrations --apply`. Never change
  or remove a line of that list that was pushed.
