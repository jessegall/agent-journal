#!/bin/sh
# The step that shows how to install Docker by hand for this system.

main() {
    local release
    release=$(cd "$(dirname "$0")/../.." && pwd -P)
    # shellcheck disable=SC1091
    . "$release/installer/lib/libraries.sh"
    load_installer_libraries "$release"
    show_docker_guide "$release" "$(find_docker_system)"
}

main "$@"
