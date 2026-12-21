# Memories

A memory is what you must still know after your context was compacted. Write it with `memories_create`, one fact each, in
one or two plain sentences.

- **Weight.** From 0 to 9: how many compactions it should last. Each compaction takes one off, and a memory at 0 fades.
- **Before you write one,** look for one that says the same with `memories_index` and change that with `memories_update`.
- **Weigh** the ones you hold with `memory_weigh` when the journal asks, and give 0 to what you no longer need.

## Permanent memories

A permanent memory never fades and is never weighed. It is in front of you for as long as you live, so it is for very
rare cases: most agents never need one, and more than three is a sign that they are not.

Make a memory permanent only when the answer to every question is yes.

1. Must you know it in every piece of work you will ever do here, not only in this task?
2. Are you certain, or as good as certain, that it will not change?
3. Did the user say it, or did you see it proven? Never something you suppose.
4. Would forgetting it do real harm, such as lost data or a promise to the user that is broken?

| Permanent | Not permanent: give it a weight |
|---|---|
| "The user never wants files in this folder deleted without being asked: it holds the only copy." | "Task 12 waits for the user's answer." |
| "The user is colour-blind: never tell states apart by colour alone." | "The tests of the login page fail since this morning." |
| "Never publish from here: another team does that." | "The user likes short answers today." |

- **Promote** a memory you have with `memories_update` and the status `permanent`. This is the usual way: give a new one a
  weight, and promote it once it proved to stay true.
- **At once** only when every answer is yes from the start, such as a rule the user gave for good: `memories_create` with
  `permanent`.
- **Not true any more?** Change or delete it at once. Set the status `active` to let it fade again.
- A rule for every agent is no memory: make it a rule with `rules_create`.
