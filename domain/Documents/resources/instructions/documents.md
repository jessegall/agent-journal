# Documents

- Before you work on a subject, look for a document about it with `search` and read it. Read a document someone names
  before you answer. Ask `documents_read` for the `chapters` first when it is long.
- A list and the search give your own documents, those of your subagents and what a user wrote. Found nothing? Look with
  `whose` set to `all` before you write a new one.
- Write guidance that will be revised with `documents_create`. When a document covers it already, revise that one.
- A next version of a document is a revision of it, never a new document. Every `documents_update` that changes the text
  is a revision of its own, and the journal keeps the earlier ones. The scope `revisions` of `documents_read` lists them;
  name one as `revision` to read it.
