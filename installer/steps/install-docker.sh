#!/bin/sh
# The step that installs Docker for this system: Docker Desktop on a Mac, Docker Engine with Compose on Linux.

main() {
    local release
    release=$(cd "$(dirname "$0")/../.." && pwd -P)
    load_step_libraries "$release"
    install_docker_for_system "$release" "$(find_docker_system)"
}

load_step_libraries() {
    # shellcheck disable=SC1091
    . "$1/installer/lib/libraries.sh"
    load_installer_libraries "$1"
}

main "$@"
