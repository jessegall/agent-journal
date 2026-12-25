---
position: 1010
---
# Docker for a project

Some work needs a database, or an app that runs in containers. Turn on Docker for the project, and its agents can start those themselves.

## Turn it on

Choose **Turn on Docker** in the menu of the project. An agent gets it from its next turn on. It starts when an agent needs it, and stops by itself when nothing uses it for a while.

## Apart from everything else

Each project has a Docker of its own. Its agents do not see the containers of another project, nor those on your computer.

| Where an agent works | Its databases |
|---|---|
| in the main folder | shared by everyone who works there |
| in a separate copy | its own, which starts empty |

So an agent that tries something out in a copy cannot break the data of another.

## Turn it off

Images and data are kept, and are there again when you turn it on.

> [!WARNING]
> When you delete the project, its images, containers and databases go too. A backup of the project does not hold them.
