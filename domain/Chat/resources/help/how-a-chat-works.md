---
position: 100
subject: Chats
---
# How a chat works

Talk with your agents, share files with them and follow their work as it happens.

Use **+** beside the chat tabs to find, open or start a chat. On a phone, tap the chat name.

## A new chat

A new chat starts a new agent. It knows only what you write in your first message, and what it gets from its project and profile.

You choose where it works: in Docker, or in a terminal on your own machine. In a terminal you run one command in the folder of your project, and the chat opens by itself. Press C there to continue an earlier chat of the project. Options you add to the command, such as `--chrome`, are saved with the chat and used again next time.

## While an agent works

- **Keep writing.** The agent gets your message while it works. You don't have to wait for its reply.
- **Stop** ends what it is doing, including its running and queued processes. What it wrote so far is kept, and it continues when you send your next message.
- **The chat shows what it does:** the files it changes, the processes it runs and the subagents it starts.
- **The chat also shows what it writes to other agents.** A message to several agents appears as one card with the number of agents; press that line to see each of them.

## Find an old message

Press **⌘K**, or **Ctrl+K**, and type. A message you find opens at its place in the chat.

To narrow the search, press **⌘K** again or the filter button. **In** looks in one chat, **Exact phrase** can change to **All words** or **Any word**, **From** takes a person or an agent, and **Date** a period. **Backspace** removes a filter.

## Charts

Numbers in a message can show as a chart. Agents draw them by themselves, and you can ask for one. It works in documents and reports too.

Point at a chart, tap it or use the arrow keys to read the numbers of one place. Press a name to hide it. **Table** shows the same numbers as text.

To write one, start a code block named `chart` with the kind and a title: `lines`, `columns`, `bars` or `share`. Then write a table with one line for each place:

```chart
columns: More chats in June
Month | Chats
May | 41
June | 58
```

## Files

Drop a file on the chat, or paste a picture in the message box. The agent can open it, and it can send you one as well. All shared files are listed under [Files](page:files.index), with the messages they appear in.

## Above the message box

- **The dock** holds cards that stay up to date, such as a task or a document you have to read.
- **Pins** are at the top of the chat. Each one opens something outside the journal that is ready for you, such as a design or a pull request.

## When something goes wrong

- **No account?** An agent needs one to run. Add it under [Accounts](page:accounts.index).
- **An agent stopped responding?** Press **Stop** and send another message. It keeps everything it knows.
