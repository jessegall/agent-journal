---
position: 1550
subject: Extensions
icon: plug
---
# Extensions

An extension adds something to your journal, such as pages of its own and new things your agents can do. Only an owner of the journal can install one.

## Before you install

An extension is part of the journal. It can see and change everything here, and it can work on the machines you connected. **Install one only if you trust whoever it comes from.** The journal can check that it fits, never that it means well.

## Install one

1. Ask the maker for the link to their extension.
2. Open [Extensions](page:settings.extensions), paste the link and choose **Review**.
3. Read what it is, what it adds and whether it fits.
4. Choose **Install** and give your password.

The journal keeps working while it installs, and you can leave the page: a notification tells you when it is done. **Stop** ends it while that button is there. If something goes wrong, everything is put back as it was, and the screen says why. Send that report to the maker.

If the extension is private, connect an account that may read it when the journal asks.

This works on a journal installed with Docker, and on one in a cluster that builds its images on its own machine. A cluster that uses a registry cannot install extensions.

## Set it up

Some extensions ask a few things right after the install. Choose **Later** to do that another time: the page of the extension then has **Set up**.

## Switch it off

Each extension has a switch in the list. Off, its pages and tools are gone and its rules for agents stop. Its data stays, and switching it on brings everything back.

## Uninstall it

Choose **Uninstall…** in the menu of the extension. You are asked what happens to its data:

- **Keep its data:** the extension goes, and everything you made with it waits under **Kept data**.
- **Delete its data:** it is gone for good. A backup is made first, unless you switch that off.

Chats, agents and tasks that the extension made for you stay.

Uninstalling stops its code. It does not undo what it did. If you don't trust an extension any more, change your passwords and keys and look at the users of your journal.

## Get the data back

Kept data is still in your journal. Under **Kept data**, choose **Install again**. Or paste the link again and install it. Everything is back.

## When the journal does not open

Ask whoever set up your journal to go to its folder on the machine, and run:

```sh
./extensions.sh off
```

The journal then starts without any extension, and your data stays. Other commands:

```sh
./extensions.sh                    # what is installed, and what is off
./extensions.sh off maker/name     # start without one
./extensions.sh on                 # start with them again
./extensions.sh remove maker/name  # build the journal without one, keeping its data
```
