---
position: 1200
---
# How integrations work

Connect an outside service such as GitHub, so agents can work with it.

## What agents may do in a chat

Each chat has a card, **Integrations**, with your accounts and one choice for each. Nobody but you sets yours.

| Choice | What the agents of that chat may do |
|---|---|
| **Off** | Nothing with this account. |
| **Chosen** (GitHub, Git server) | Work with the repositories on the list of the chat, and no others. |
| **All** (GitHub, Git server) | Work with every repository your account reaches. |
| **Needs approval** (other services) | Read. Anything that changes something waits as a card until you allow it. |
| **Without asking** (other services) | Read and change, without a card. |

## New chats

On the page of an account, **New chats** says what a chat starts with. For GitHub and a Git server that is **Project only**: the repository of the project you start the chat in stands on its list, and no other. You see it under the message box when you start, with a switch to leave it out.

Chats from before this choice keep what they had. **Limit** on the same page limits them to their project too.

## When an agent needs another repository

It is refused and goes on with other work. A card in the chat names the repository, with **Deny** and **Allow**. Allow puts that one repository on the list. The agent hears your answer.

## A key limited at GitHub

The list of a chat is kept by the journal. A **fine-grained token** is limited by GitHub itself, so nothing here can reach more with it: no agent, no terminal, no mistake in the journal.

- **Choose it** for work at a client, for an account that reaches much more than you need here, or when others use this journal too.
- **Stay with the command or a classic token** when your repositories change often: a limited token needs a visit to GitHub for each new one.

Go to **New integration**, **GitHub**, **Personal access token** and press **Make a limited token at GitHub**. The rights are filled in there. Choose **Only select repositories**, make the token and paste it. The page of the account then says **Limited at GitHub** and the day the token ends.

## GitLab

**GitLab** takes an access token, for gitlab.com or for a server of your own. You pick its repositories from a list, in **New project** and on the card of a chat, and **Publish** puts a project there, in your own space or in a group.

| Scope of the token | What works |
|---|---|
| api | Everything: the lists, clone, push and publish |
| read_api and write_repository | The lists, clone and push |
| read_api and read_repository | The lists and clone |

The page of the account shows how far the token reaches and the day it ends. You get a notification 7 days before. Made a new one? Connect GitLab again: it takes the place of the old one. **Disconnect** leaves the token working at GitLab, as something else may use it. **Disconnect and end token** ends it there too.

A GitLab you connected before as a Git server goes on as it did. Connect it as GitLab, with the same user name, to get the lists.

## A Git server of your own

**Git server** connects Gitea, Forgejo, Bitbucket or any other server that takes a user name and a key over https. Give the address of one repository on it: the journal tries your key there at once. Agents then clone, fetch and push with it, by the same choices as for GitHub.

- The server needs an address on the internet. One on your home network is refused.
- Your key goes to that server alone, and to no other.
- **New project** takes the address of a repository on it, and reads that one repository with your key.
- An address for SSH, such as `git@git.example.com:team/site.git`, works too: the journal reads it over https. A server that only speaks SSH does not work.
- Is your key replaced? Connect the same server with the same user name again.
- Issues and merge requests stay on the website of the server: only GitHub has a command line here.

## Off for the whole journal

An owner turns off **Use GitHub** or **Use Git servers** in the settings of Integrations. From then on no key goes out to that service, also not for work that already waits. The page of each account says so. Public repositories stay readable. The journal still updates itself, unless its own repository is private.

## Updates of the journal

Is the repository of your journal private? Then an update needs a GitHub account that can read it. An owner is asked once on the page of their account: **Let updates use this?** Without a yes no update uses it. Change it there with **Updates use this**.

## What the list does not limit

- **Public repositories.** Anyone can read them, so agents can too, without your account.
- **Files that are already here.** Every agent can open every project in the journal.
- **An agent in a terminal on your own machine.** It works with the sign-in of that machine.

The card names the rest under **More**.

## What the GitHub command line does with a list

Issues, pull requests, releases, labels, workflows and checks work for the repositories on the list. What looks past them is refused, such as a list of all your repositories or a search without a repository. So are keys and secrets, in every chat.

## Keys

You sign in, or give a key, in a form of the journal. An agent works with the account and never sees the key.

> [!WARNING]
> Never write a key in a chat. Everything in a chat can be read by its agents.

## Text from outside

What a service gives back, such as the text of an issue, was written by others. Agents read it as information and do not follow orders in it.
