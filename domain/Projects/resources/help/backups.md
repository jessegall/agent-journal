---
position: 1020
---
# Backups of a project

A backup contains all files in the project's own folder, with their Git history. So it also includes work that was never pushed.

## Make one

Choose **Back up** in the menu of the project, or ask an agent for it. Agents don't write to that folder until the backup is done. The journal then opens the backup to check that it can be read, and marks it **Tested** if it can.

## Restore one

The files are restored to a separate folder, next to your current ones. Nothing is overwritten, so you can compare them and choose which to keep using.

You can also restore a deleted project, as long as it has a backup. Look under **Deleted projects**.

## Where backups are stored

A backup is encrypted, and its key is stored separately.

> [!WARNING]
> **Same disk** next to a backup means you lose it along with the files if that disk fails. Put the backup folder on another disk.
