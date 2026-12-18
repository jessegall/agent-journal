# The rebuild

Version 6 was written from scratch, part by part, on the engine (`app/Engine`), by the rules of the domain development
guideline. Every part is rebuilt and the old code is deleted.

- **Still being worked on**: the frontend, whose pages are wired back onto the component library and its style.
- **Not rebuilt**: Problems and Reporting, which are gone for good; Sequences, Sharing and Assignments, which come later.
- A part that is rebuilt later is written new in `domain/<Name>`: nothing is copied or adapted from the old code in the
  Git history (see "Old code is marked and replaced whole").
