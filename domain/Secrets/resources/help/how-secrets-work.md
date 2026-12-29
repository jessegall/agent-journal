---
position: 1220
---
# How secrets work

A secret is a key or password saved under a name. An agent can use it in a command without ever seeing it.

## Give one to an agent

- **In a message.** Press the lock beside the message box and choose the secret. The message then shows a placeholder, such as `[[secret:01J…]]`, instead of the key.
- **Through its profile.** Share the secret with a profile. Every agent on that profile may then use it.

## What happens with it

The agent puts the placeholder in its command, and the program gets the real value. If the program prints it, the journal replaces it with the placeholder before the agent or the chat sees it.

> [!WARNING]
> Never write a key in a chat, a note or a document. If you did, create a new key at the service and delete the old one there.
