---
position: 810
---
# What an agent may reach

Under **Access**, a profile says what its agents may use and change. An empty list of tools or folders means all are allowed. Agents can't use any secret or address until you add it.

| Part | What you choose |
|---|---|
| Tools | what it may do with files, the shell and the web |
| Journal tools | what it may do in the journal, such as making tasks |
| Folders | where in the project it may change files |
| Secrets | which keys it may use, without ever seeing them |
| Network access | which addresses it may reach besides websites |

> [!NOTE]
> The folder limit only applies to tools that change files. Shell commands can reach any folder, so don't allow the shell if an agent must stay in one folder.

## Addresses

An agent on the server can only reach websites. Does it need another address, such as SSH on a machine of yours? Add that address with its port.

An agent can also ask for one. You then get a card in the chat with **Allow** and **Deny**. If you turn on **Open addresses without asking**, it doesn't need to ask.

A private address, such as one in your own network, is always blocked.
