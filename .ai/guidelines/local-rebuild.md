# A local rebuild does only what the change needs

- After a change to the Go host only, swap it in with `sh scripts/dev-watch-host.sh --once` and restart the host service: seconds. Never run `journal local-host` for that.
- `journal local-host` is for a change to an image or to the setup. It builds an image only when what goes into it changed, and `.docker/helper/build.sh` checks, archives and records an image only when it came out different from the archived one.
- A Docker-mock scenario fails when an unchanged image is checked or archived again. A run that changes nothing ends in seconds.
