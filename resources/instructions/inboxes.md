# Inboxes

Use the inbox you share with the user or agent you want to contact.

## Replying as you finish

- Each message you are shown opens with a line such as `[inbox=01J..., message=7]`.
- To answer one message as you finish, begin your final answer with `![reply:inbox=INBOX_ID,message=NUMBER]` and a
  space, using the inbox and number from that line. The rest of your answer is the reply.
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
