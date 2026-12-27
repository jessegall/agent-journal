---
position: 1300
---
# How plugins work

A plugin is a package you approve to an exact release. You switch it on for each project.

## What it can bring

- Skills for agents.
- Checks of a project. A plugin may bring a program of its own for that. You see it as **Run its own program** before you approve the release.
- Tools for agents.
- A dashboard on the page of the project. In a chat of that project you open it from the three dots.

## Which folders it checks

The folders are set for each project, on the page of the plugin for that project, under **Folders**.

- **Checked**: the folders it reads.
- **Left out**: what it skips in them, such as tests, libraries and generated files. `**/tests` stands for every folder called tests, and `**/*.test.ts` for every such file.

A plugin that can look for them fills in both lists the first time you switch it on. From then on they are yours: nothing changes them but you, or an agent you ask.

Such a plugin also has a button beside **Folders** that looks again, such as **Auto detect**. What it finds replaces both lists.

## A release

Nothing of a plugin runs before you approved that release. You see what is in it, and an agent can review it for you. A new release waits for your approval again, and the old one works on until then.

An agent can propose a plugin, or a newer release of one. A card in its chat then shows what it is, where it comes from and what it may do more. Only you, as an owner of the journal, press **Approve**, and the project of that agent gets it at once. When its address is new here, you press **Load** first: until then the journal does not contact it.

## Where it runs

A plugin runs in a container of its own, with the files of the project it is switched on for.
