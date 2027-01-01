#!/bin/sh
# Runs one of the installer's Docker steps named by STEP with mocks for the screens, the user's id, sudo and the
# package commands, so a test sees which screens showed, what ran and what the log holds.
set -eu

# The steps come first, so the mocks below take the place of the commands they would run.
# shellcheck disable=SC1091
. "$RELEASE/resources/terminal/lib/texts.sh"
JOURNAL_BUNDLE="$RELEASE/resources/terminal"
# shellcheck disable=SC1091
. "$RELEASE/resources/terminal/lib/menu.sh"
# shellcheck disable=SC1091
. "$RELEASE/scripts/lib/docker-removal.sh"
# shellcheck disable=SC1091
. "$RELEASE/installer/lib/install-docker.sh"
# shellcheck disable=SC1091
. "$(dirname "$0")/chosen-answer.sh"
# shellcheck disable=SC1091
. "$RELEASE/installer/lib/agents-docker.sh"

main() {
    JOURNAL_TEXTS="$RELEASE/resources/terminal/texts.tsv"
    local status=0
    # The password is typed on the terminal, so the step runs in one of its own, and what it prints goes through files.
    if [ "${IN_TERMINAL:-no}" = no ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0' > '$HOME/printed' 2> '$HOME/faults'" /dev/null < /dev/null > /dev/null || status=$?
        cat "$HOME/printed"
        cat "$HOME/faults" >&2
        exit "$status"
    fi
    case "$STEP" in
        rights)
            gain_admin_rights "$RELEASE" "Install Docker?" "Your journal needs it." "Install"
            # The rights are kept by a program beside the installer.
            wait
            ;;
        engine) set_up_docker_engine apt ubuntu "$HOME/engine.log" ;;
        compose) set_up_compose apt ubuntu "$HOME/compose.log" ;;
        profile) allow_agents_docker "$RELEASE" yes ;;
        project-profile)
            # A host that can load profiles; what is run as admin is kept.
            mkdir -p "$HOME/bin"
            printf '#!/bin/sh\n' > "$HOME/bin/apparmor_parser"
            chmod +x "$HOME/bin/apparmor_parser"
            PATH="$HOME/bin:$PATH"
            as_admin() { printf '%s\n' "$*" >> "$HOME/ran"; }
            allow_projects_docker "$RELEASE"
            ;;
        guide)
            # Docker counts as installed once the guide was shown as often as the test names.
            is_docker_installed() { [ "$(wc -l < "$HOME/shown")" -ge "${GUIDES_BEFORE_DOCKER:-1}" ]; }
            is_docker_running() { true; }
            show_docker_guide "$RELEASE" apt
            ;;
        access) show_docker_access_guide "$RELEASE" ;;
        checksum)
            # The Mac's shasum, answering with the digest the test worked out for the download.
            shasum() { printf '%s  %s\n' "$DOWNLOAD_DIGEST" "$3"; }
            verify_docker_desktop "$HOME/download"
            ;;
        remove | keep)
            as_admin() { keep_admin_command "$@"; }
            # INSTALLED names what this run installed, none for a Docker that was there before.
            [ "${INSTALLED:-apt}" = none ] || remember_installed_docker "${INSTALLED:-apt}"
            [ "$STEP" = remove ] || keep_installed_docker
            remove_installed_docker
            ;;
    esac
}

# Mocks the screen: keeps its name and gives the choice the test named.
run_one_screen() {
    basename "$1" .json >> "$HOME/shown"
    chosen_answer "$1" "${CHOICE:-continue}"
}

print_docker_work_folder() { printf '%s\n' "$HOME"; }

# The values of a screen are kept, a name and a value a line.
write_docker_values() {
    local file=$1
    shift
    printf '%s\n' "$@" > "$HOME/values"
    printf '%s\n' "$file"
}

# Docker's packages are on the machine when the test says they were there before the run.
dpkg() { [ "${DOCKER_PRESENT:-no}" = yes ]; }

# The user's id is the one the test names: 0 for root.
id() { printf '%s\n' "${USER_ID:-0}"; }

# Sudo remembers the password only when the test says so; asking for it and keeping the rights are kept.
sudo() {
    case "$1" in
        -n)
            if [ "${2:-}" = -v ]; then
                printf 'rights-kept\n' >> "$HOME/ran"
                return 1
            fi
            [ "${SUDO_REMEMBERS:-no}" = yes ]
            ;;
        -v) printf 'password-typed\n' >> "$HOME/ran" ;;
        *) "$@" ;;
    esac
}

add_apt_docker_source() { printf 'source-added-for-%s\n' "$1"; }

install_apt_docker_packages() {
    printf 'packages-installed\n'
    [ "${FAIL_AT:-}" != packages ]
}

systemctl() { printf 'docker-%s\n' "$1"; }

# Removing Docker is kept: each command it runs with administrator rights.
keep_admin_command() {
    printf '%s\n' "$*" >> "$HOME/ran"
    [ "${FAIL_AT:-}" != removal ]
}

install_apt_compose_package() { printf 'compose-installed\n'; }

# The system needs the agents' profile, which it does not hold yet; adding it is kept.
needs_agent_profile() { return 0; }

has_agent_profile() { return 1; }

add_agent_profile() { printf 'profile-added\n' >> "$HOME/ran"; }

fail() {
    printf '%s\n' "$1" >&2
    exit 1
}

main "$@"
