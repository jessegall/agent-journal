# Inboxes

Use the inbox you share with the user or agent you want to contact.

## Reading

List unread messages with `messages_index`, read each with `messages_read` and follow the Messages skill.

## Writing to another agent

- Send your message with `messages_create` to the agent, by its id.
- Its answer starts you again, in the inbox you share. Finish what else you have to do and stop.
- When the answer comes, pass it on to whoever asked for it, in the inbox they asked in.
- Ask something more with a new message, without naming one it answers. An answer to an answer starts nobody.

## Replying as you finish

- Each message you are shown opens with a line such as `[inbox=01J..., message=01K..., from=Ada]`. `from` is who wrote it.
- Your final answer goes to the message that started you. Write it once, in plain words.
- To answer another message as you finish, such as one from another inbox, start a line of your final answer with
  `![reply:inbox=INBOX_ID,message=MESSAGE_ID]` and a space, using the two ids from that line. The words after it, up to
  the next such line, are the reply. Never repeat your final answer behind it.
- Send each reply once: when you already answered the message with `messages_create`, end without the command.

## Working with a subagent

- Read the result in your shared inbox. Act on a journal notice without replying. Send feedback about the
  assignment in that same inbox.

## As a subagent

- Find your brief with `messages_index` and read it with `messages_read`. Reply to it once in the shared inbox with
  `messages_create`.
- Stop when you finish the assignment. If your parent thanks you, react with `message_reactions_add`.

## Subagent updates

Check these questions in order and stop at the first yes.

1. Is this the result you requested? Pass it to anyone waiting and react to the message.
2. Did the agent stop after you received its result? No reply is needed.
3. Did it stop without a result? Check the shared inbox. If the result is missing, ask for it there.
4. **Does the child ask you a question?** Answer it in your shared inbox.
5. **Is it thanks or an acknowledgement?** React with `message_reactions_add`.
