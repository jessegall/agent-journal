# Agent Journal

## Installing

Install on a Mac or Linux host running Docker with the Compose plugin. First review the host supervisor package and
prepare its owner-only enrollment request. Use the reviewed installer outside the checkout and pin the local Docker
endpoint, project, branch, runtime policy and service manager in that request.

```sh
JOURNAL_HOST_REQUEST="$request" JOURNAL_HOST_INSTALLER="$reviewed_installer" sh install.sh
```

The installer checks the engine and project before it touches the checkout. An existing installation keeps its data
and owner. A fresh installation uses the terminal menu and provisions the owner after the first healthy release.
Without a terminal, supply the owner password through a file descriptor using `JOURNAL_OWNER_PASSWORD_FD=3`.
The password reaches the app on standard input and only its hash is stored.

## Terminal chats in a linked project

Get a folder link from **Projects**, run it in the project directory, and confirm the link on the page. Run
`journal claude` or `journal codex` from the directory or any of its subdirectories. With several linked servers, `journal` asks which
one to use. You can also pass a server explicitly with `journal --server journal.example.com claude`.

The project keeps its launcher in `.journal/journal`. Each server's origin, key and verified launcher bundles live
in `.journal/<server>/`, and each chat has a private configuration home in `.journal/<server>/<chat>/`. The chat
loads the skills its Journal profile was given and links the project's skills for that program. The launcher installs
in a writable directory already on `PATH` and the link adds a Git exclude for the project's `.journal/` directory.
Rerunning the folder link moves the project's older home-directory links into this layout.

Choose **Project tools** in the `journal` menu, or run `journal tools`. **Send my files** and **Get files** show what
differs between this folder and the Journal server, in that direction. Choose the files on the project's page, or name
them, then run the command it shows, such as `journal tools send TRANSFER`. A file that is replaced is kept in
`.journal/<server>/kept` first.

Claude Code adds `/journal-send` to each chat. In current Codex, use `$journal-send`. Older versions that support
custom prompts can use `/prompts:journal-send`. Both clients use the same commands as the menu.

## Updating automatically

The installed host supervisor follows the HTTPS branch pinned in the enrollment request. It stages the branch tip by
full commit ID, rechecks that tip before deploying, and uses the recipes and Compose policy installed by the owner.

Register updates for an existing installation with the same reviewed package and request.

```sh
JOURNAL_HOST_REQUEST="$request" JOURNAL_HOST_INSTALLER="$reviewed_installer" sh enable-updates.sh
```

The request identifies the existing installation by engine and project. The installed systemd user unit or launchd job
runs the supervisor and records its health in the private instance directory.

## Importing profile drafts and installing shipped readers

Run `php artisan profile:draft-import <profile> <source> <commands> <expected>` to save a script and its command definitions from local files. `<expected>` is the draft revision being replaced.

Run `php artisan process:install-shipped-readers` to approve the project’s shipped readers that match its installed tools. Pass `--project=<key>` to select a project other than the local one.

## Rebuilding a development database

A rebuild discards every row and makes the schema again from the migrations, so keep a dump first if anything in it
matters: `docker compose exec app php artisan migrate:fresh --seed --force`. The supervisor records the database baseline and preserves the previous generation before a deployment rebuild.

## Licence

Copyright 2026 Jesse Gall.

The journal is under the [Functional Source License, version 1.1, with Apache 2.0 as its future licence](LICENSE.md)
(FSL-1.1-ALv2). You may use, change and pass it on for any purpose, also inside a company and to build software you
sell, except a competing use: offering the journal, or a version of it, to others as a commercial product or hosted
service. Two years after a version is released, that version is also available under the Apache License 2.0.

A commercial licence without this condition is available from the copyright holder.
