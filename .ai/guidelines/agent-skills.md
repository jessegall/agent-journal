# Writing agent skills
## Purpose

Write for the agent about to do the work. Start with one short sentence that tells it when to act and what to do. Use the skill description to say when to read it, for example “Read before answering messages.”

## Labels and wording

Give the skill a short name such as “Messages”. Label each section with its subject or action, such as “Reading messages”, “Reply or reaction” or “Choosing a weight”. Put the question in the decision steps, rather than in the heading.

Use everyday words, active verbs and short sentences. Address the agent as “you”. Say “When asked to review your memories, choose a weight for each one.” Leave out counters, warnings and what happens to stored memories. Avoid em dashes. Aim for 80 lines or fewer. Split distinct jobs into separate skills.

## Instructions

Use short lists. Tell the agent when to act, which action to take and, where needed, which tool to use. Copy each journal tool’s exact MCP name. Refer to a journal record by type and number, for example task 7 or doc 3.

Keep the judgment the tool cannot supply. For example, tell the agent to name a process “frontend test suite”. Leave the argument list, required fields, allowed values and return fields to the schema. Include script syntax or an example only when the agent needs it to do the work.

Leave out how the journal stores, routes, counts, retries, enforces or displays things. Leave out release history and warnings the journal already gives at the time. When a rule changes the next action, give that action directly.

In skills about messages, tell the agent to react when no written reply is needed. Tell it to act on a genuine journal notice without replying to it.

## Decision steps

Pick the decision an agent is most likely to get wrong. Give it one numbered list under a short, specific label. Introduce it with “Check these questions in order and stop at the first yes.” Put exceptions first. Give one action for each answer and a final action for the remaining case.

## Editing a skill

Check each proposed line in order and stop at the first yes.

1. Does it explain what the journal does internally or repeat what the agent will be told? Remove it. Keep a separate instruction only if the agent has a choice to make.
2. Does it repeat the tool schema? Remove the field description. Keep any advice about choosing a useful value.
3. Is the wording harder than what you would say to a colleague? Rewrite it in ordinary English.
4. Would removing it leave the agent unsure what to do or when? Keep it.
5. Otherwise, remove it.

End the skill with how to find and read existing work when that is part of the job. Verify tool names and update every affected skill in the same commit when a tool changes.

## Shipping the skill

Keep these author instructions out of the shipped text. Put the journal's Markdown in `resources/instructions` and a domain's in `domain/<Domain>/resources/instructions`; the file's path without `.md` is its key, and the key orders the pieces within their part. Give the file one title matching the skill name and distinct section headings.

The journal reads the folder of every running domain by itself, so a switched-off domain takes its pieces away. Each domain
writes about its own tools only; the journal's own pieces name none of them. A piece an agent may not always get is left out
by an `InstructionFilter`, named in the domain class's `instructionFilters()`. A text may use the placeholders the journal and the domains register, such as `{{ agent.name }}` and `{{ journal.tools }}`; text in a code example is left as it is.
