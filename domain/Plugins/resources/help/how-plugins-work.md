---
position: 1300
---
# How plugins work

A plugin is an add-on. You approve each release before it can run, and turn the plugin on per project.

## What a plugin can add

- Skills for agents.
- Checks for a project. A plugin may include its own program for this. If it does, you see **Run its own program** before you approve the release.
- Tools for agents.
- A dashboard on the page of the project. In a chat of that project you open it from the three dots.
- Profiles for agents that use its tools.
- Settings that you choose for each project.

## Which folders it checks

The folders are set for each project, on the page of the plugin for that project, under **Folders**.

- **Included**: the folders it reads.
- **Excluded**: what it skips in them, such as tests, libraries and generated files. `**/tests` means every folder called tests, and `**/*.test.ts` for every such file.

Some plugins can find these folders and fill in both lists the first time you turn them on. After that, only you, or an agent you ask, can change them.

Such a plugin also has a button next to **Folders** that searches again, such as **Auto detect**. The result replaces both lists.

## A release

No part of a plugin runs until you approve its release. You see what is in it, and an agent can review it for you. A new release needs your approval too. The old one keeps working until then.

An agent can propose a plugin, or a newer release of one. A card in its chat then shows what it is, where it comes from and which new permissions it asks for. Only an owner of the journal can press **Approve**, and the project of that agent then gets it right away. If the journal hasn't used its address before, you press **Load** first. Until then, the journal doesn't connect to it.

## Where it runs

A plugin runs in a container of its own, with the files of the project it is switched on for.
