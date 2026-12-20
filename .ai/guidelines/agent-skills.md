# Writing skills and instructions for agents

Write for the agent about to do the work, in the words you would use to a colleague.

- Start with one short sentence: when to act, and what to do. The description says when to read it, such as Read before answering
  messages.
- Give it a short name, and each section its subject: Reading messages, Choosing a weight. Use short lists, short sentences and you.
- Name the exact MCP tool. Say what the tool cannot: when to use it and how to choose a good value. Leave the fields to its schema.
- Where agents often choose wrong, give one numbered list: Check these questions in order and stop at the first yes. The
  exceptions come first.
- Leave out how the journal works inside, its history, warnings it gives by itself, and counters.
- At most 80 lines. Two jobs are two skills.

Check each line, and stop at the first yes.

1. Does it say what the journal does inside, or what the agent will be told anyway? Remove it.
2. Does it repeat the schema? Remove it.
3. Would the agent be unsure what to do without it? Keep it. Otherwise remove it.

## Where they stand

- The journal's own stand in `resources/instructions`, a domain's in that folder of the domain. The path is the key, and the order.
- A domain writes about its own tools only. A piece not every agent gets is left out by an `InstructionFilter`.
- A text may use the placeholders of the journal and the domains, such as `{{ agent.name }}`.
- Change every skill that names a tool in the commit that changes the tool.
