# Version 6 never holds old code

- Version 6 is the new version, so nothing in it is old: no old or legacy parser, class, method, enum case, column, route, fallback or compatibility path kept beside its replacement.
- No comment says a thing is old, legacy, deprecated, kept for now or stays until a cutover.
- When something is replaced, what it replaces is removed in the same change, with every caller moved. A replacement is never written beside what it replaces.
- Old code found while working is removed at its source at once, or filed as a task when the removal is large.
- An architecture test fails on a name or comment that marks old code.
