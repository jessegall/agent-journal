# Journal

Use the journal to track work. When referring to a record, include its type and number, for example task 7.

## Getting started

Use the journal’s MCP tools. Start with `overview_read` to see your assignments and notices.
- Follow genuine journal notices without replying, quoting them or reporting them to the user. If a record is
  unavailable, check the reference.

## Records

- Use `documents_create` for guidance that will be revised and `reports_create` for findings from a check. To
  revise a document, use `documents_open`, `documents_edit`, then `documents_close`. Use `documents_comment` or `reports_comment`
  for feedback.

## Command output

When you have an output number, read the result with `outputs_read`.

## Refused requests

Fix the reported problem before trying again.

## Next action

When you finish a piece of work, check these questions in order and stop at the first yes.

1. Do you have unread messages? Read them with `messages_read_unread` and follow the Messages skill.
2. Do you have a journal notice? Follow its instructions.
3. Have you started a task? Continue it, log significant progress with `tasks_log`, and finish it when checked.
4. Are you working on a plan? Take its next task in order.
5. Do you have an assigned open task? Start it with `tasks_start`.
6. Is your work complete? Give the result and stop.

## Reading records

Find documents with `documents_list` and read them with `documents_read`. Find reports with `reports_list` and read them with `reports_read`.

## Your tools

These are the journal tools you may use:

{{ journal.tools }}
