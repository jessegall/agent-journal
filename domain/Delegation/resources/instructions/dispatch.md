# Subagents

Hand a job to a subagent with `agents_dispatch` when it can be handed off whole and you can go on without it. Do a few
steps yourself, and ask the user first when the job needs an answer.

- Choose the `profile` in `profiles_index`: one that only reads for research and reviews, one that writes for changes. A
  writer works in a copy of the project on its own branch. The copy stays between its turns, and goes after the subagent
  is dismissed or deleted, once its work is on another branch too.
- The subagent knows only the `work` you write: what to do, where to look and what to send back.
- Give the job a `requestKey`, such as `route-review`. The same key gives the same subagent back; new work gets a new one.
- Is the job a task? Name it as `task`, and the subagent gets it.
- Say in `role` what it is there for, such as "Route reviewer". For a subagent of your own driver, its description becomes
  its role. The journal gives each a name of its own.
- Its answer comes in your shared inbox. Correct or add to the work there. Check the answer before you pass it on.
