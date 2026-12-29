---
position: 1010
---
# Docker for a project

Some work needs a database, or an app that runs in containers. Turn on Docker for the project, and its agents can start those themselves.

## Turn it on

Choose **Turn on Docker** in the menu of the project. Agents can use it from their next reply. Docker starts when an agent needs it, and stops after a while without use.

## Each project is separate

Each project has its own Docker. Its agents can't see the containers of other projects or those on your machine.

| Where an agent works | Its databases |
|---|---|
| in the main folder | shared by everyone who works there |
| in a separate copy | its own, which starts empty |

So an agent that tries something out in a copy cannot break the data of another.

## Turn it off

Your images and data are kept and come back when you turn it on again.

> [!WARNING]
> When you delete the project, its images, containers and databases go too. A backup of the project does not include them.
