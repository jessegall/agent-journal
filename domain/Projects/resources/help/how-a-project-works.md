---
position: 1000
---
# How a project works

A project gives agents a folder or a repository to work in, on your machine or on the server.

## Make one

- **A folder on your machine.** Run one command in it. It links the folder and starts a chat there.
- **A repository.** The journal clones it, and agents work with it on the server.

## Separate copies

An agent that changes files can get a separate copy on its own branch. Your folder doesn't change until the work is merged.

## Docker

Does the work need a database, or containers of its own? Turn on Docker for the project. Its agents then share their own Docker, separate from other projects.

## Backups

You can back up the files of a project. A backup is encrypted. When you restore one, it is placed next to your current files, so you can look first.

> [!WARNING]
> A backup on the same disk does not help when that disk breaks. The page of the project shows where it is stored.
