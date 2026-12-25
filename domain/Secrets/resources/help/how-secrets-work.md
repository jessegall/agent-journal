---
position: 1220
---
# How secrets work

A secret is a key or a password under a name. An agent can use it in a command and never sees it.

## Give one to an agent

- **In a message.** Press the lock beside the message box and choose the secret. The message holds a token, such as `[[secret:01J…]]`, in place of the key.
- **For its profile.** Share the secret with a profile. Every agent on that profile may then use it.

## What happens with it

The agent writes the token in its command. The program gets the real value. When the program prints it, the journal puts the token back before the agent or the chat sees it.

> [!WARNING]
> Never write a key in a chat, a note or a document. Did it happen? Make a new key with the service, and take the old one away there.
