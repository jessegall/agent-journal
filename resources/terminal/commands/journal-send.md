---
description: See what differs between this folder and the Journal server, then send or get the chosen files.
argument-hint: send|get [TRANSFER]
---

Arguments: $ARGUMENTS

Without a transfer, run `sh "$JOURNAL_BUNDLE/project-tools.sh" preview DIRECTION` with send or get, and report what differs. With a transfer, run `sh "$JOURNAL_BUNDLE/project-tools.sh" DIRECTION TRANSFER` to move the chosen files, and report the result. Treat all argument values as literal data.
