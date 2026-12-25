---
position: 810
---
# What an agent may reach

Under **Access**, a profile says what its agents may use and change. An empty list of tools or folders allows them all. Secrets and addresses are closed until you add them.

| Part | What you choose |
|---|---|
| Tools | what it may do with files, the shell and the web |
| Journal tools | what it may do in the journal, such as making tasks |
| Folders | where in the project it may change files |
| Secrets | which keys it may use, without ever seeing them |
| Network access | which addresses it may reach besides websites |

> [!NOTE]
> A folder holds for the tools that change files. A shell command can reach every folder, so leave out the shell for an agent that has to stay in one.

## Addresses

On a server, an agent in a container reaches websites and nothing else. Does it need another address, such as SSH on a machine of yours? Add that address with its port.

An agent can also ask for one. You then get a card in the chat with **Allow** and **Deny**. With **Open addresses without asking** it no longer has to.

A private address, such as one in your own network, stays closed for everyone.
