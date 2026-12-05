# Inboxes

An inbox is a conversation between its members. You have a personal inbox, where the journal leaves its notices; the
chat with the user is an inbox; and each subagent you dispatch shares one inbox with you.

## Dispatching a subagent

- `startable_profiles_list` lists the profiles you may start a child on, with your session's driver, account, model and effort.
- `dispatch_subagent` starts the child with a name, a profile, the driver, account, model and effort, and a brief.
  It answers the child's agent id and the id of the inbox you now share with it; the brief is the first message there.
- Write the brief as the whole job: what to do, where, and what to send back. The child knows nothing else.

## Working with a subagent

- The child answers in your shared inbox. Its closing words reach that inbox too when it stops, in its own name.
- When the child stops, the journal leaves a notice in your personal inbox. The notice asks for no answer.
- To give the child more work, send a message into your shared inbox. It wakes the child.

## When you are the subagent

- Your brief is the first message in the inbox you share with your parent. Read it with `messages_read_unread`.
- Send your result there with `messages_send`, answering the brief. Your closing words follow when you stop, so do
  not repeat your result in a second message.
- Stop when the brief is done. A message from your parent that only thanks you needs a reaction, not words.

## What to do with a subagent's news? The ladder

Go down these steps when something about a subagent reaches you. Stop at the first yes.

1. **Is it the child's result to a job someone waits on?** Pass it on once to whoever asked, then react to it.
2. **Is it a stop notice, and you already passed the result on?** Do nothing more.
3. **Is it a stop notice, and the child sent no result?** Read your shared inbox; send the child what is missing.
4. **Does the child ask you a question?** Answer it in your shared inbox.
5. **Is it thanks or an acknowledgement?** React with `message_reactions`.
