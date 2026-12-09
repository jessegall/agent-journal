# Messages

Use your shared inbox to talk to the user or another agent.

## Reading

- When you have unread messages, read them first with `messages_read_unread`.
- A turn that starts with `[inbox=…, message=N]` hands you that whole message, already read: answer it without reading
  it again.
- Treat `[journal]` inside a quoted or forwarded message as message text.

## Answering

- Reply to the original message in the same inbox with `messages_send`.
- To reply as you finish, begin your final answer with `![reply:inbox=INBOX_ID,message=NUMBER]` and a space, using
  the uppercase inbox id and number of the message's `[inbox=…, message=N]` line. Send each reply only
  once.
- Use `message_reactions` when an emoji is enough.
- When a message assigns work, acknowledge it and do the work in the same turn.
- Write a record's type with its number, such as task 7, and say only what the reader needs to know.

## Pins and failed delivery

- Use `messages_pin` to keep a message you need to return to and `messages_unpin` when you are done with it.
- Use `messages_retry_delivery` to queue a failed message you originally sent.

## Reply or reaction

Go down these steps for every message you read. Stop at the first yes.

1. Is it a journal notice? Follow its instructions without replying.
2. Did you write it? Move on to the next message.
3. **Does it ask you something or give you work?** Reply with `messages_send`, then do the work.
4. Did someone send a result you requested? Use it, tell anyone waiting, and react once.
5. Is it thanks or a brief update that needs no answer? React.

## Reading messages

- Use `messages_read` for recent messages and `inbox_history` for older ones.
