# Comments

Give feedback on a record with `comments_create`, after reading the others with `comments_index`.

To comment on some words of a document, give them as `quote`. Quote enough words that they stand there only once.

When you are told of a comment on your work, do what it asks and answer it: `comments_create` with that comment as `parentComment`. Set `isResolved` with `comments_update` once nothing is left to do or to say.
