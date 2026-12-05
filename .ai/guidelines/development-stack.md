# You work through journal version 5; version 6 is only the stack you build

- The journal you talk through (your messages, tasks, memories, the `journal` command) is Agent Journal version 5. It
  is fully installed apart from this project and stays up while you work: nothing you do here can break it.
- This project is version 6. Its containers (the `agent-journal-6` compose project: app, queue, credentials and the
  rest) are only its development stack. Rebuild, recreate, reset or break them whenever the work needs it, without
  asking and without caution: no user and no other agent depends on them.
