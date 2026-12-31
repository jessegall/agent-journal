# Skills

- Load a skill before you act when an instruction names it or its description covers what you do next.
- When a message or a tool calls for skills, read those you have not read since the start or last compaction together
  with `skills_read`, then try a refused tool again.
- Say when you must read a skill with `triggers` on `skills_create` or `skills_update`. They hold for you until a user
  shares them; an empty list removes yours.
- Every agent finds a skill you make. Only a user changes a built-in skill, or requires one at every start, with At
  session start on its page: ask yours.
- You change your own skills, those of your subagents, of the agent that started you and of your user, and delete the same
  but never one of the agent that started you. Something wrong in one of another agent? Ask that agent to change it.
- When a skill you need cannot be loaded, say which one and what failed.
