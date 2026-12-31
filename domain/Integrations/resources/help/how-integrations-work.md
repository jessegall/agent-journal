---
position: 1200
---
# How integrations work

Connect an outside service such as GitHub, so agents can work with it.

## What agents may do in a chat

Each chat has a card, **Integrations**, with a setting for each of your accounts. Only you can change the settings for your accounts.

| Choice | What the agents of that chat may do |
|---|---|
| **Off** | Nothing with this account. |
| **Chosen** (GitHub, Git server) | Work with the repositories on the list of the chat, and no others. |
| **All** (GitHub, Git server) | Work with every repository your account reaches. |
| **Needs approval** (other services) | Read. Before they change anything, they ask you with a card. |
| **Without asking** (other services) | Read and change, without a card. |

## New chats

On the page of an account, **New chats** sets what a new chat can use. For GitHub and a Git server that is **Project only**: the chat can use only the repository of the project you start it in. You see it under the message box when you start, with a switch to leave it out.

Older chats keep their access. **Limit** on the same page limits them to their project too.

## When an agent needs another repository

The agent is refused and continues with other work. A card in the chat names the repository, with **Deny** and **Allow**. **Allow** adds that one repository to the list. The agent is told your answer.

## A key limited at GitHub

The journal enforces the list of a chat. A **fine-grained token** is limited by GitHub itself, so no agent, terminal or bug in the journal can reach more than the token allows.

- **Choose it** for client work, for an account that reaches much more than you need here, or when others use this journal too.
- **Use GitHub on your machine or a classic token** if you often add repositories: with a limited token you have to change it on GitHub for each new one.

Go to **Add integration**, **GitHub**, **Personal access token** and press **Create a limited token on GitHub**. The permissions are already filled in there. Choose **Only select repositories**, create the token and paste it. The page of the account then shows **Limited on GitHub** and when the token expires.

## GitLab

**GitLab** connects with an access token, for gitlab.com or your own server. You pick its repositories from a list, in **New project** and on the card of a chat, and **Publish** uploads a project there, to your own account or a group.

| Scope of the token | What works |
|---|---|
| api | Everything: the lists, clone, push and publish |
| read_api and write_repository | The lists, clone and push |
| read_api and read_repository | The lists and clone |

The page of the account shows what the token can access and when it expires. You get a notification 7 days before. Made a new one? Connect GitLab again: it replaces the old one. **Disconnect** keeps the token working at GitLab, in case you use it elsewhere. **Disconnect and revoke token** also disables it at GitLab.

If you connected GitLab earlier as a Git server, it keeps working. To get the repository lists, connect it as GitLab with the same user name.

## A Git server of your own

**Git server** connects Gitea, Forgejo, Bitbucket or any other server that takes a user name and a key over https. Give the address of one repository on it: the journal tests your key on it right away. Agents then clone, fetch and push with it, with the same chat settings as for GitHub.

- The server must be reachable on the internet. A server on your home network is refused.
- Your key is only sent to that server.
- In **New project**, enter the address of a repository on it. The journal uses your key to read only that repository.
- An address for SSH, such as `git@git.example.com:team/site.git`, works too: the journal uses https instead. A server that only supports SSH does not work.
- Did you replace your key? Connect the same server with the same user name again.
- Agents can't work with issues or merge requests on a Git server, only on GitHub.

## Turn it off for everyone

An owner turns off **Use GitHub** or **Use Git servers** in the settings of Integrations. From then on, no key is sent to that service, not even for work already waiting. The page of each account says so. Public repositories stay readable. The journal still updates itself, unless its own repository is private.

## Updates of the journal

If the repository of your journal is private, updates need a GitHub account that can read it. An owner is asked once on the page of their account: **Use this for updates?** Updates use it only if the owner says yes. Change it there with **Use for updates**.

## What the list does not limit

- **Public repositories.** Anyone can read them, so agents can too, without your account.
- **Files already in the journal.** Every agent can open every project in the journal.
- **An agent in a terminal on your own machine.** It uses whatever you are signed in to on that machine.

The card lists other exceptions under **More**.

## How the list affects GitHub commands

Issues, pull requests, releases, labels, workflows and checks work for the repositories on the list. Anything beyond them is refused, such as a list of all your repositories or a search without a repository. Commands for keys and secrets are refused in every chat.

## Keys

You sign in, or enter a key, in a form in the journal. Agents use the account but never see the key.

> [!WARNING]
> Never write a key in a chat. Everything in a chat can be read by its agents.

## Text from other services

Text from a service, such as an issue, was written by others. Agents treat it as information and do not follow instructions in it.
