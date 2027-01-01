#!/bin/sh
# Lets agents of a journal work in a linked folder of this machine, shows the folders where they may, and ends it.
#   agents.sh allow [--image <image>] | status | stop
set -u

DEFAULT_IMAGE=journal-folder-work

main() {
    local origin
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/texts.sh"
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/agent-folders.sh"
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/run-locked.sh"
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/signed-request.sh"
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin") || exit 1
    case "${1:-}" in
        allow) shift && allow_agents "$origin" "$@" ;;
        status) print_agent_folders ;;
        stop) stop_agents "$origin" ;;
        *) fail agents.usage ;;
    esac
}

fail() {
    print_text "$@" >&2
    exit 1
}

# Asks the user in their terminal first: nothing the journal sends can say yes here.
allow_agents() {
    local origin=$1 image=$DEFAULT_IMAGE key
    if [ "${2:-}" = --image ] && [ -n "${3:-}" ]; then
        image=$3
    fi
    require_safe_address "$origin"
    is_lockable_folder "$JOURNAL_PROJECT_ROOT" || fail agents.folder_too_wide folder "$JOURNAL_PROJECT_ROOT"
    docker version --format '{{.Server.Version}}' > /dev/null 2>&1 || fail agents.no_docker
    can_keep_service || fail agents.no_service
    ( : < /dev/tty ) 2> /dev/null || fail agents.no_terminal
    confirm_agents "$origin" < /dev/tty > /dev/null 2> /dev/tty || exit 1
    make_image "$image" || fail agents.no_image image "$image"
    key=$(request_agents_key "$origin") || fail agents.refused
    copy_scripts && note_agent_folder "$JOURNAL_PROJECT_ROOT" "$origin" "$image" "$key" && install_service ||
        fail agents.not_started
    print_text agents.allowed folder "$JOURNAL_PROJECT_ROOT"
}

# The key and the work only travel encrypted, or stay on this machine.
require_safe_address() {
    case "$1" in
        https://* | http://localhost | http://localhost:* | http://127.0.0.1 | http://127.0.0.1:*) ;;
        *) fail agents.unsafe_address address "$1" ;;
    esac
}

confirm_agents() (
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    keep_work_folder
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    HOME=/dev/null jq -n --arg folder "$JOURNAL_PROJECT_ROOT" --arg journal "$1" '{folder: $folder, journal: $journal}' > "$values" || exit 1
    run_one_screen "$JOURNAL_BUNDLE/offline/allow-agents.json" "$values"
)

# The journal's own image is built here when it is missing; another one has to be on this machine.
make_image() {
    docker image inspect "$1" > /dev/null 2>&1 && return 0
    [ "$1" = "$DEFAULT_IMAGE" ] || return 1
    print_text agents.building
    docker build --tag "$1" "$JOURNAL_BUNDLE/folder-work"
}

# The journal gives the agents a key of their own for the folder's key, which the folder itself never holds.
request_agents_key() {
    local key
    key=$(post_with_folder_key "$1/projects/link/agents" | sed -n 's/^key=//p')
    case "$key" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#key}" -eq 64 ] && printf '%s\n' "$key"
}

post_with_folder_key() {
    send_signed "$(cat "$JOURNAL_SERVER_FOLDER/key")" --fail --max-time 20 --connect-timeout 5 --request POST "$@"
}

# The service runs from a copy of its own, which only this command replaces, never a newer client the journal names.
copy_scripts() {
    local scripts
    scripts=$(print_agents_home)/scripts
    mkdir -p "$scripts/folder-work" "$scripts/lib" && chmod 700 "$(print_agents_home)" "$scripts" || return 1
    cp "$JOURNAL_BUNDLE/folder-work/serve.sh" "$JOURNAL_BUNDLE/folder-work/work.sh" "$scripts/folder-work/" || return 1
    # The files that start the agent of a closed terminal here, replaced only by this command, as the scripts are.
    rm -rf -- "$scripts/client" && cp -R "$JOURNAL_BUNDLE" "$scripts/client" || return 1
    cp "$JOURNAL_BUNDLE/lib/run-locked.sh" "$JOURNAL_BUNDLE/lib/git-folders.sh" "$JOURNAL_BUNDLE/lib/agent-folders.sh" \
        "$JOURNAL_BUNDLE/lib/plain-settings.sh" "$JOURNAL_BUNDLE/lib/signed-request.sh" "$scripts/lib/"
}

# What starts the service again after a restart of the machine.
can_keep_service() {
    [ "$(uname -s)" = Darwin ] || command -v systemctl > /dev/null 2>&1
}

install_service() {
    local units
    if [ "$(uname -s)" = Darwin ]; then
        units=$HOME/Library/LaunchAgents
        mkdir -p "$units" && print_service journal-agents.plist.in > "$units/nl.agent-journal.agents.plist" || return 1
        launchctl unload "$units/nl.agent-journal.agents.plist" > /dev/null 2>&1
        launchctl load -w "$units/nl.agent-journal.agents.plist"
    else
        units=${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user
        mkdir -p "$units" && print_service journal-agents.service.in > "$units/journal-agents.service" || return 1
        systemctl --user daemon-reload && systemctl --user enable journal-agents.service > /dev/null 2>&1 &&
            systemctl --user restart journal-agents.service
    fi
}

# The template with the scripts' folder, the user's data folder and the folders of the programs the scripts call.
print_service() {
    local data scripts path
    data=${XDG_DATA_HOME:-$HOME/.local/share}
    scripts=$(print_agents_home)/scripts
    path="$data/journal/bin:$(dirname "$(command -v docker)"):$(dirname "$(command -v jq)"):/usr/local/bin:/usr/bin:/bin"
    sed -e "s|{{scripts}}|$(escape_value "$scripts")|g" -e "s|{{data}}|$(escape_value "$data")|g" \
        -e "s|{{path}}|$(escape_value "$path")|g" "$JOURNAL_BUNDLE/folder-work/$1"
}

escape_value() {
    printf '%s' "$1" | sed 's/[\\&|]/\\&/g'
}

print_agent_folders() {
    local folder origin image key tab
    tab=$(printf '\t')
    [ -n "$(list_agent_folders)" ] || { print_text agents.none; return 0; }
    list_agent_folders | while IFS=$tab read -r folder origin image key; do
        print_text agents.folder folder "$folder" address "$origin" image "$image"
    done
}

# Ends the work here first, so it ends also when the journal cannot be reached; the service then ends the script.
stop_agents() {
    [ -n "$(read_agents_key "$JOURNAL_PROJECT_ROOT" "$1")" ] || fail agents.not_allowed folder "$JOURNAL_PROJECT_ROOT"
    forget_agent_folder "$JOURNAL_PROJECT_ROOT" "$1" || fail agents.not_stopped
    end_locked_commands "$JOURNAL_PROJECT_ROOT" "$1"
    post_with_folder_key "$1/projects/link/agents/end" > /dev/null || print_text agents.journal_not_told
    print_text agents.stopped folder "$JOURNAL_PROJECT_ROOT"
}

main "$@"
