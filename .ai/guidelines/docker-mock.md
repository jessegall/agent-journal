# Docker steps are tested with the Docker mock

- Everything an installation does with Docker is tested against the Docker mock in the normal suite: install, update, boot, start, stop, image builds and pins, the scripts in `.docker` and `scripts`, and the scripts compose runs.
- A change to such a script or step ships with its Docker-mock scenario in the same commit. Never push a pipeline change that no scenario runs.
- The same scenarios run against a real Docker only from the separate installation suite, never from `composer test`.
- Everything that talks to Docker has such a test, a session's whole life too: starting a session, a conversation through it (a chat message goes in through the journal and the host to a mock program, the reply comes back and the open page is told), stopping it, and a host restart with what happens to its containers. No code that runs a docker command or depends on a container is written or changed without its Docker-mock test in the same commit, and no session fix is handed to the user before that test passes.
