# Subagents

Start a subagent with `agents_dispatch` when a job can be handed off whole and you can go on without it.

## Choosing to dispatch

Check these questions in order and stop at the first yes.

1. Is the job a few steps you can do now? Do it yourself.
2. Does the job need the user's answer first? Ask the user, and dispatch afterwards.
3. Do you only need something read, searched or reviewed? Dispatch it to a profile whose agents only read.
4. Does the job change files? Dispatch it to a profile whose agents may write. It works in a copy of the project on a branch of its own.
5. Otherwise, do it yourself.

## Writing the dispatch

- Choose the profile from `profiles_index` by what the job needs, and pass its number as `profile`.
- Give a short `name` that says the job, such as "Route review".
- Write `work` as a whole brief: what to do, where to look, and what to send back. The subagent knows only what you write there.
- Pass a `requestKey` that names the job, such as `route-review`. Calling again with the same key gives back the same subagent, so a lost answer never starts the work twice. Use a new key for new work.

## Reading the answer

- The subagent answers in its inbox with you. Its answer is shown to you in this conversation, with its name, number and inbox.
- To add to the work or correct it, write in that inbox with `messages_create`. The subagent answers the newest message.
- Check what a subagent brings back before you report it to the user.
