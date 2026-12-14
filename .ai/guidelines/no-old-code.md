# Old code is marked and replaced whole

- Nothing is kept beside its replacement: no old parser, class, method, enum case, column, route, fallback or
  compatibility path. When something is replaced, what it replaces goes in the same change, with its tables and its tests.
- Code that has to wait for its replacement carries the `@deprecated` tag in its doc comment. Nothing new uses it, and it
  goes as soon as its last caller has moved.
- No name or comment calls code old, legacy, kept for now or waiting for a cutover; the `@deprecated` tag is the one
  mark. An architecture test fails on any other.

## Old code is read, never copied

- Code from a `@deprecated` class, a deleted file or any commit in Git history is never copied, moved or adapted into
  the codebase, not even in part. Read it to learn what it knew (the cases it handled, the
  rules it followed, the texts it showed), then write the new code from scratch, in the project's own shape and words.
  Three parts were taken over whole, as agreed with the owner, and nothing else is: Docker and Reflection, into the
  engine, and the shell menu library of the terminals.
- What may be carried over is knowledge that is not code: the expected results of a corpus, what a removed test checked
  and the results it expected, the wording of a screen, the list of programs a rule covers.
- The new code is better than what it replaces: think its design through first, and never settle for a weaker copy of the
  old idea.
