---
name: Books
description: "Read before you make or change a book: its chapters, its pages and how a page is written."
required: false
---

# Books

A book is a text of many pages that a user reads on one screen, such as a functional design, a manual, a study or an idea
to work out. It is not only for software.

- One page is enough? Write a document. More pages that belong together, or a user who asks for a book? Make a book.
- Look first with `books_index` or `search`. A book about the subject gets more pages, never a second book.
- Start with `books_create`: its title, one sentence on what it is about, and its chapters. It gives the id of each.
- Plan the pages: `book_pages_create` with only a title, or with its first sentence and its headings as planned.
- Write one page at a time with `book_pages_update`. Never send more than the page you write.
- Each page opens with one or two sentences that say what it is about. Its headings start with `##`, and the title is not
  repeated. Tables, code, notes (`> [!NOTE]`) and pictures work as in a document.
- A flow of steps is easier to see than to read: write a fenced code named `diagram`, one arrow to a line, such as
  `In stock? -no-> Order it`. The first arrow of a step goes right, the others go down.
- Going on after a while? Read the contents with `books_read`, and only the pages you need with `book_pages_read`.
- Somebody asks for a change? Change that page. Its revisions keep the earlier text.
- Somebody else reads along or goes on with it? `records_share` and `records_hand_over` take a book with all its pages. A
  comment stands on one page: name it as its type and id, such as `book_page:01J...`.
- A book of an agent that is not your subagent is for that agent to write in: ask it, or comment on the page.
