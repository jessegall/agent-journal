# Documents

A document is a text that lasts: a design, a decision, an agreement. Before you work on a subject, look for one with
`search` and read it with `documents_read`: its `chapters` first when it is long. Nothing found? Look with `owner` set
to `all`. Before you write or change one, read the skill Documents.

**Hand-ins.** Another agent gave you the work and your answer is longer than a few lines? Hand it in with
`reports_hand_in`, which the user sees as a hand-in: a title, one sentence with what came out of it, and the whole text.
That agent gets one line, so nothing is cut off, and reads the rest with `documents_read`. End your turn with just
`Done.` then. Say with `type` what it is: a design, a guide or a decision
is a `document`, which the user gets on a card in the chat; what you found or did is a `report`, which stands under
Hand-ins and never in the list of documents. `documents_index` finds it with the filter `reports`.
