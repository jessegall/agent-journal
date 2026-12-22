# Toolkits

Toolkits are shared by everyone in the journal: a toolkit is a named group of tools, and an image is a set of toolkits
that agents start on.

## A tool is missing

Check these questions in order and stop at the first yes.

1. Does a toolkit with the tool exist? Find it with `toolkits_index` and tell the user which image to pick.
2. Did the user ask for the tool, or does the work need it? Make a toolkit with `toolkits_create`, or add the tool to one
   with `toolkits_update`, and tell the user it builds.
3. Did a build fail? Read why with `toolkits_index` and try again with `toolkit_builds_retry`.
4. Otherwise, tell the user which tool is missing.
