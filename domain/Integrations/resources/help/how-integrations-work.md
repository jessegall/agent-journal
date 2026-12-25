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
| **Chosen** (GitHub) | Work with the repositories on the list of the chat, and no others. |
| **All** (GitHub) | Work with every repository your account reaches. |
| **Needs approval** (other services) | Read. Anything that changes something waits as a card until you allow it. |
| **Without asking** (other services) | Read and change, without a card. |

## New chats

On the page of an account, **New chats** says what a chat starts with. For GitHub that is **Project only**: the repository of the project you start the chat in stands on its list, and no other. You see it under the message box when you start, with a switch to leave it out.

Chats from before this choice keep what they had. **Narrow** on the same page limits them to their project too.

## When an agent needs another repository

It is refused and goes on with other work. A card in the chat names the repository, with **Deny** and **Allow**. Allow puts that one repository on the list. The agent hears your answer.

## What the list does not limit

- **Public repositories.** Anyone can read them, so agents can too, without your account.
- **Files that are already here.** Every agent can open every project in the journal.
- **An agent in a terminal on your own computer.** It works with the sign-in of that computer.

The card names the rest under **More**.

## What the GitHub command line does with a list

Issues, pull requests, releases, labels, workflows and checks work for the repositories on the list. What looks past them is refused, such as a list of all your repositories or a search without a repository. So are keys and secrets, in every chat.

## Keys

You sign in, or give a key, in a form of the journal. An agent works with the account and never sees the key.

> [!WARNING]
> Never write a key in a chat. Everything in a chat can be read by its agents.

## Text from outside

What a service gives back, such as the text of an issue, was written by others. Agents read it as information and do not follow orders in it.
