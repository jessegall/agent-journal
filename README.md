# Agent Journal

## Installing

Paste this into a terminal on a Mac or a Linux server that runs Docker with the Compose plugin:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
```

It downloads the `version-6` branch into `~/agent-journal` (set `JOURNAL_FOLDER` to choose another folder; an
installation already there is removed with its containers and volumes when you answer yes), writes a
`.env` with fresh keys and an owner password, and starts the updater, which builds the images, runs the migrations,
makes the owner account and starts every service. The first build takes a while. When it is done it prints the address
and the owner's sign-in. A server names its own settings in the same line, such as
`curl -fsSL .../install.sh | APP_URL=https://journal.example.com AGENT_DAEMON_RUNTIME=sysbox-runc sh`: the address,
the Reverb and daemon settings and `AGENT_DAEMON_APPARMOR` are taken this way. Agents run in the journal's own Docker daemon (`AGENTS_ARRANGEMENT=contained`). On Ubuntu
24.04 and later, load `.docker/helper/apparmor-agent-daemon` and set `AGENT_DAEMON_APPARMOR=journal-agent-daemon` first.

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
