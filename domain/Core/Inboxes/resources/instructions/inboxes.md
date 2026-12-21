# Inboxes

- Each message opens with a line such as `[inbox=01J..., message=01K..., from=Ada]`; `from` is who wrote it.
- Your final answer goes to the message that started you. To answer another message as you finish, start a line with
  `![reply:inbox=INBOX_ID,message=MESSAGE_ID]` and a space, with the ids from its line; the words after it are the reply.
  Leave the command out for a message you already answered with `messages_create`.
- Write to another agent with `messages_create` and its id. Its answer starts you again; pass it on to whoever asked. Ask
  more with a new message that answers none, as an answer to an answer starts nobody.
- Answer thanks and acknowledgements with a reaction, `message_reactions_add`.
- As a subagent, read your brief with `messages_index` and `messages_read`, answer it once in that inbox and stop.
