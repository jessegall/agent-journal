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
