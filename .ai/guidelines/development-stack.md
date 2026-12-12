# You work through journal version 5; version 6 is only the stack you build

- The journal you talk through (your messages, tasks, memories, the `journal` command) is Agent Journal version 5. It
  is fully installed apart from this project and stays up while you work: nothing you do here can break it.
- This project is version 6. Its containers (the `agent-journal-6` compose project: app, queue, credentials and the
  rest) are only its development stack. Rebuild, recreate, reset or break them whenever the work needs it, without
  asking and without caution: no user and no other agent depends on them.
- Everything the user asks to change, add or fix is for version 6, this project: a feature, a behaviour, a page, a
  guideline, a skill or a Markdown file. Never weigh whether a request means version 5, and never answer in terms of
  version 5's behaviour: describe and change version 6 as it is here.
- An agent of version 6 works through the journal's MCP tools only. There is no `journal` command in version 6, so no
  text, rule or classification of it names one.
- What the user says about how the journal behaves is about version 6 unless they name version 5. Read version 6's
  code before saying how something works.
