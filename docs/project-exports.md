# Local projects: install and cutover steps

## Exporting project folders to the agent daemon

The installation decides which folders on the machine agents may work in. It lists each in `project-exports.list` in
the installation folder, one a line: an id of a-z, 0-9 and -, a space, then the folder's absolute path (spaces are
fine). Lines starting with `#` and blank lines are left out.

1. Edit `project-exports.list`; only the installation changes it, never the journal.
2. The updater's install runs `.docker/updater/write-project-exports.sh`, or run it yourself from the installation
   folder. It refuses a missing folder (the daemon never gets an empty one in its place), a folder reached through a
   symbolic link, a folder of the machine itself or a whole home folder, an export inside another, an id listed twice,
   and a folder holding another mounted filesystem.
3. It writes `compose.exports.yaml`, one exact bind per export into the agent daemon at
   `/srv/journal/project-exports/<id>`, never creating its source, and adds that file to `COMPOSE_FILE` in `.env`.
4. The daemon is recreated with the new binds when the services start; end the agents' sessions first, so no running
   agent loses its folder mid turn.

## Cutting over to the profile state at the bottom

Every session's stack rests on the profile state. A stack opened before that change rests on a state that no longer
exists and cannot be restored, so its session is ended once:

1. Run `php artisan sessions:rebuild-stacks` in the app container.
2. It stops the container of every live session whose stack does not rest on the profile state, ends the session and
   closes its stack, and prints how many it ended.
3. Each agent starts on the profile state the next time it starts. Its messages, questions, outputs and drafts stay in
   their own rows, where the states that need them find them again.
