# Decisions and agreements are written down

- A design choice the work needs (a name, a visibility, where a value lives) is decided, never asked of the owner.
  Write each one down with its reason, for the owner to read later.
- An agreement with the owner goes into the guideline file it belongs to, in the same change as the code it shapes.
- Agents read the guidelines in `AGENTS.md`, which is made from these files: run `composer guidelines` after every change
  of one.
