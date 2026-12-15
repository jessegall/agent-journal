# Agent Journal

## Installing

Install on a Mac or a Linux machine. Run this one line in a terminal:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
```

The installer checks the machine first. When Docker or Docker Compose is missing it offers to install them: Docker
Engine on Debian, Ubuntu and Fedora, Docker Desktop on a Mac. Then it asks where to put the journal and which port it
listens on, builds and starts it. Open the address it prints and make the first user on its setup page. Run the line
again on a machine that already has a journal to replace it or to install another one in a different folder.

Without a terminal the installer asks nothing, so Docker with its Compose plugin must already run: it uses
`~/agent-journal` and the first free port from 54700. Set `JOURNAL_FOLDER` or `APP_PORT` to choose another.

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

## Rebuilding a development database

A rebuild discards every row and makes the schema again from the migrations, so keep a dump first if anything in it
matters: `docker compose exec app php artisan migrate:fresh --seed --force`.

## Licence

Copyright 2026 Jesse Gall.

The journal is under the [Functional Source License, version 1.1, with Apache 2.0 as its future licence](LICENSE.md)
(FSL-1.1-ALv2). You may use, change and pass it on for any purpose, also inside a company and to build software you
sell, except a competing use: offering the journal, or a version of it, to others as a commercial product or hosted
service. Two years after a version is released, that version is also available under the Apache License 2.0.

A commercial licence without this condition is available from the copyright holder.
