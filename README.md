# Agent Journal

## Installing

Paste this into a terminal on a Mac or a Linux server that runs Docker with the Compose plugin:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
```

It first asks you to choose the owner password, typed where nothing shows it. It then downloads the `version-6`
branch into `~/agent-journal` (set `JOURNAL_FOLDER` to choose another folder; an installation already there is removed
with its containers and volumes when you answer yes), writes a `.env` with fresh keys, and starts the updater, which
builds the images, runs the migrations and starts every service. Last it hands the password to the app, which keeps
only its hash, and prints the address and the owner's email. The first build takes a while. Without a terminal, name a
descriptor that holds the password: `... | JOURNAL_OWNER_PASSWORD_FD=3 sh 3<"$password_file"`. A server names its own settings in the same line, such as
`curl -fsSL .../install.sh | APP_URL=https://journal.example.com AGENT_DAEMON_RUNTIME=sysbox-runc sh`: the address,
the Reverb and daemon settings and `AGENT_DAEMON_APPARMOR` are taken this way. Agents run in the journal's own Docker daemon (`AGENTS_ARRANGEMENT=contained`). On Ubuntu
24.04 and later, load `.docker/agent/apparmor-agent-daemon` and set `AGENT_DAEMON_APPARMOR=journal-agent-daemon` first.

## Terminal chats in a linked project

Get a folder link from **Projects**, run it in the project directory, and confirm the link on the page. Run
`journal claude` or `journal codex` from the directory or any of its subdirectories. With several linked servers, `journal` asks which
one to use. You can also pass a server explicitly with `journal --server journal.example.com claude`.

The project keeps its launcher in `.journal/journal`. Each server's origin, key and verified launcher bundles live
in `.journal/<server>/`, and each chat has a private configuration home in `.journal/<server>/<chat>/`. The chat
loads the skills its Journal profile was given and links the project's skills for that program. The launcher installs
in a writable directory already on `PATH` and the link adds a Git exclude for the project's `.journal/` directory.
Rerunning the folder link moves the project's older home-directory links into this layout.

Choose **Project tools** in the `journal` menu, or run `journal tools`. **Workspace worktree** creates a checkout of
committed HEAD in `.journal/worktrees/<environment>/<agent>`. Worktrees are shared by the project's linked
servers. **Workspace clone** creates a new folder in the linked project and checks out the requested revision.

**Project push** clones a public HTTPS repository into a Journal server volume. Enter the absolute volume path and
an SSH host you can already access, or leave the SSH host blank if the volume is mounted locally. The command
publishes the clone as `project/` inside that volume.

Claude Code adds `/journal-push`, `/journal-clone` and `/journal-worktree` to each chat. In current Codex, use
`$journal-push`, `$journal-clone` or `$journal-worktree`. Older versions that support custom prompts can use
`/prompts:journal-worktree` and its counterparts. Both clients use the same commands as the menu.

## Updating automatically

An installation made with the line above updates itself already.

An installation can keep itself on the newest commit of its branch. A small updater container fetches
`.docker/updater/update.sh` from the repository every ten seconds and runs it; the script checks whether the branch has a
newer commit and, when it has, writes that commit's files into the installation folder, rebuilds, runs the migrations
when the commit changed one, and restarts. The installation folder is never a git checkout.

The app restarts as a rolling update: the `web` service in front holds the published port, the new app container starts
beside the old one, and the old one stops once the new one is healthy, so the journal keeps answering through an
install. Migrations run before the switch, so a migration must leave the code before it working.

To turn it on for an installation made by hand, run this in the installation folder:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/enable-updates.sh | sh
```

It writes `JOURNAL_ROOT` and `JOURNAL_BRANCH` into `.env` and starts the updater.

A contained installation (`AGENTS_ARRANGEMENT=contained` in `.env`) also gets its contained services and runner image
rebuilt. Follow what it does with `docker compose logs -f updater`, and turn it off with `docker compose stop updater`.

Know what you switch on: the updater holds the Docker socket, which gives it root on the server, and it runs whatever
the branch holds within seconds of each push.

## Importing profile drafts and installing shipped readers

Run `php artisan profile:draft-import <profile> <source> <commands> <expected>` to save a script and its command definitions from local files. `<expected>` is the draft revision being replaced.

Run `php artisan process:install-shipped-readers` to approve the project’s shipped readers that match its installed tools. Pass `--project=<key>` to select a project other than the local one.

## Rebuilding a development database

A rebuild discards every row and makes the schema again from the migrations, so keep a dump first if anything in it
matters: `docker compose exec app php artisan migrate:fresh --seed --force`. The updater does the same by itself when
a commit changes or removes a migration, since nothing is released yet.

## Licence

Copyright 2026 Jesse Gall.

The journal is under the [Functional Source License, version 1.1, with Apache 2.0 as its future licence](LICENSE.md)
(FSL-1.1-ALv2). You may use, change and pass it on for any purpose, also inside a company and to build software you
sell, except a competing use: offering the journal, or a version of it, to others as a commercial product or hosted
service. Two years after a version is released, that version is also available under the Apache License 2.0.

A commercial licence without this condition is available from the copyright holder.
