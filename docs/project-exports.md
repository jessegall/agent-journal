# Local projects: install and cutover steps

## Cutting over to the profile state at the bottom

Every session's stack rests on the profile state. A stack opened before that change rests on a state that no longer
exists and cannot be restored, so its session is ended once:

1. Run `php artisan sessions:rebuild-stacks` in the app container.
2. It stops the container of every live session whose stack does not rest on the profile state, ends the session and
   closes its stack, and prints how many it ended.
3. Each agent starts on the profile state the next time it starts. Its messages, questions, outputs and drafts stay in
   their own rows, where the states that need them find them again.
