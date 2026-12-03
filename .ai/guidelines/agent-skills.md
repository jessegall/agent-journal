# Agent skills: how an agent reads them and how one is written

## How an agent reads a skill

- A session is handed its skills once, at its first run: the skills its profile and context select from the newest ready generation are written into the session's folder, which each run mounts read-only where its driver reads skills (`App\Skills\SessionSkillService`). A child agent gets its skills the same way as any agent.
- The agent loads a skill with its driver's own way of loading skills, before it uses the tools the skill covers. A skill's description says when to read it: "Read before reading or answering messages."
- An agent reaches the journal only through its MCP tools, so a skill names tools exactly as their `#[Name]` says (`messages_read_unread`, `dispatch_subagent`), never a shell command.

## Where a skill lives

- A skill is a Markdown file in its owner's `resources/skills` (core's in `resources/skills/core`, a domain's in `domain/<Domain>/resources/skills`) and one class implementing `App\Skills\Contracts\Skill`: its key (`journal-<subject>`), its name, its description, its condition and `SkillSections::fromFile(...)`. Core lists its classes in `app/Skills/Shipped`; a domain returns them from its `skills()`.
- The condition says who is handed it, from `App\Skills\Conditions\Conditions`: `everyone()`, `granted(...)`, `profiles(...)`, `profileBases(...)`, `drivers(...)`. A skill every agent needs, such as journal, messages, inboxes, tasks and plans, is `everyone()`, as every agent, a subagent included, gets its work through its inbox.

## How a skill is written

Write it in the shape of version 5's memory skill:

1. A title and one short paragraph that says what the thing is, in plain words.
2. A few short sections of rules, each a list: the tool to use for each action, with its arguments where they matter.
3. One ladder for the decision the agent gets wrong most: numbered questions, "go down these steps and stop at the first yes", each step saying exactly what to do.
4. Last, how to read what exists: the tools that list and read it.

- Every line tells the agent what to do and when. Never explain how the journal works inside, never tell its history, and never describe a tool's arguments that the tool's own schema already describes.
- Plain words, short sentences, no em dashes, at most about 80 lines. Anything longer is two skills.
- Name every row with its type and number (task 12, doc 3), and every tool by its exact name.
- A message that needs nothing more gets a reaction, never a reply, and a journal notice is acted on, never answered: every skill whose subject sends messages says so where it applies.
- When a tool is renamed or removed, every skill that names it changes in the same commit.
