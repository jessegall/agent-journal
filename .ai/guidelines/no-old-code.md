# Old code is marked and replaced whole

- Version 6 holds old code only where a replacement is being built beside it on purpose: the old bus (`app/Bus`) and
  each old subject a domain is rebuilt from scratch for, such as the inboxes and messages. Every type of such old code
  carries the `@deprecated` tag in its doc comment.
- Nothing new uses `@deprecated` code. Callers move to the replacement one at a time, and the old code is deleted, with
  its tables, once nothing uses it.
- Outside that, nothing is kept beside its replacement: no old parser, class, method, enum case, column, route,
  fallback or compatibility path. When something is replaced, what it replaces goes in the same change.
- No name or comment calls code old, legacy, kept for now or waiting for a cutover; the `@deprecated` tag is the one
  mark. An architecture test fails on any other.

## Old code is read, never copied

- Code from a `@deprecated` class, a deleted file or any commit in Git history is never copied, moved or adapted into
  the codebase, not even in part. Read it to learn what it knew (the cases it handled, the
  rules it followed, the texts it showed), then write the new code from scratch, in the project's own shape and words.
- What may be carried over is knowledge that is not code: the expected results of a corpus, what a removed test checked
  and the results it expected, the wording of a screen, the list of programs a rule covers.
- The new code is better than what it replaces: think its design through first, and never settle for a weaker copy of the
  old idea.
