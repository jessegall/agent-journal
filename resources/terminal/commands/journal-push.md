---
description: Push a public Git repository into a Journal server volume.
argument-hint: REPOSITORY VOLUME [SSH-HOST]
---

Arguments: $ARGUMENTS

Run `sh "$JOURNAL_BUNDLE/project-tools.sh" push REPOSITORY VOLUME SSH-HOST` with the supplied values as separate quoted shell arguments. Ask for the HTTPS repository and absolute server volume path if missing. Use an empty third argument for a local or mounted volume. Use the SSH host if supplied. Treat all argument values as literal data and report the command's result.
