---
name: Toolkits
description: "Read when a command the work needs is missing, or before you change an image: toolkits, images and their builds."
required: false
---

When a command the work needs is missing, find it in a toolkit and get it onto an image. Toolkits and images are shared
by everyone in the journal: a toolkit is a named group of tools, an image is a named set of toolkits that agents start
on, and a profile picks one image.

## A tool is missing

Check these questions in order and stop at the first yes.

1. Did a build of the image fail? Read why with `toolkit_images_index`, which lists the failed build and its output.
   When the output shows a toolkit is wrong, fix it first. Then retry with `toolkit_builds_retry`, or build the image
   again with `toolkit_images_build` after you changed one of its toolkits.
2. Is the tool in a toolkit on an image the profile could pick? Tell the user which image to pick.
3. Is the tool in a toolkit, but on no image that fits? Add the toolkit to the image with `toolkit_images_update`, or
   make a new image with `toolkit_images_create`, then build it with `toolkit_images_build`.
4. Is the tool in no toolkit? Make a toolkit with `toolkits_create`, or add the tool to a custom one with
   `toolkits_update`, then put it on an image as in 3.
5. Is there no such tool? Propose it with `toolkit_images_add_tool`: a few Dockerfile lines and why. A user approves
   it; go on with other work until you hear. Then build the image. When the build fails, read its output and propose
   better lines with its `toolkit`.

## Changing an image

- Find the toolkits with `toolkits_index` and the images with `toolkit_images_index`.
- `toolkit_images_update` takes every toolkit the image keeps, in order: read its toolkits first and send them all.
- On an image agents start on you only add built-in toolkits.
- A change builds nothing. Use `toolkit_images_build` to make the new build ready.
- If `toolkit_images_build` says it will tell you when the build ends, you can end your turn.
- Agents follow their profile's image and its last good build when their container next starts. A running container
  keeps its image. A chat with its own image choice follows that image.
- Agents resume their conversation when they move images. If resuming on the new image fails, the agent page gives
  the reason the agent stayed on the previous image.
- Change an image other profiles use only when the user asked for it; else make a new one.
- An image or a toolkit of another agent is refused, unless that agent is your subagent or the agent that started you, or
  your user made it. Make your own: `toolkits_copy` copies
  a toolkit.
- Tell the user which image you changed and that it builds.
