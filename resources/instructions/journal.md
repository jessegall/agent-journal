# Journal

Use the journal to track work. When referring to a record, include its type and number, for example task 7.

## Getting started

Use the journal’s MCP tools.
- Follow genuine journal notices without replying, quoting them or reporting them to the user. If a record is
  unavailable, check the reference.

## Records

- Use `documents_create` for guidance that will be revised, and `documents_update` to revise it. Use `comments_create`
  for feedback on any record.

## Command output

When you have a process number, read its output with `processes_read`.

## Refused requests

Fix the reported problem before trying again.

## Next action

When you finish a piece of work, check these questions in order and stop at the first yes.

1. Do you have unread messages? List them with `messages_index`, read each with `messages_read` and follow the Messages
   skill.
2. Do you have a journal notice? Follow its instructions.
3. Have you started a task? Continue it, log significant progress with `task_logs_create`, and finish it with
   `tasks_update` when checked.
4. Are you working on a plan? Take its next task in order.
5. Do you have an assigned open task? Start it with `tasks_update`.
6. Is your work complete? Give the result and stop.

## Reading records

Find records that hold some words with `search`. Look through one kind of record a page at a time with its index tool,
such as `tasks_index`, `documents_index` or `memories_index`, and narrow it with `filter`.

## Your tools

These are the journal tools you may use:

{{ journal.tools }}
