#!/bin/sh
# Runs a host on this Mac itself, outside any container, so New chat can start an agent with the machine's own command
# line, logins and tools.   sh scripts/machine-host.sh   (safe to run again)
set -eu

main() {
    local folder label journal_url host
    cd "$(dirname "$0")/.."
    . scripts/lib/settings.sh
    . scripts/lib/templates.sh
    . scripts/lib/hosts.sh
    folder="$HOME/.agent-journal-6/machine"
    label="nl.journal.machine-host"
    journal_url="http://localhost:$(read_app_port)"
    build_programs "$folder/bin"
    forget_unknown_machine "$folder"
    host=$(enroll_machine "$folder" "$journal_url")
    write_service "$folder" "$label"
    restart_service "$label"
    echo "Host $host runs on this machine; its log is $folder/machine-host.log."
}

read_app_port() {
    local port
    port=$(read_setting APP_PORT)
    echo "${port:-54700}"
}

# The host and the programs its agents call, built for this Mac from the checkout.
build_programs() {
    mkdir -p "$1"
    (cd programs/runner && env CGO_ENABLED=0 go build -o "$1/" ./cmd/journal-runner ./cmd/journal-hook)
}

# A database made again no longer knows the host, and would refuse its secret on every call: it is enrolled again.
forget_unknown_machine() {
    [ -s "$1/host-id" ] || return 0
    is_host_known "$(cat "$1/host-id")" && return 0
    echo "The database no longer knows host $(cat "$1/host-id"): enrolling this machine again." >&2
    rm -rf "$1/host-id" "$1/state"
}

# The journal enrolls the host once; a host already enrolled keeps its state.
enroll_machine() {
    local enrolment host
    if [ -s "$1/host-id" ]; then
        cat "$1/host-id"
        return 0
    fi
    enrolment=$(docker compose exec -T app php artisan agents:host-enroll machine --root "$HOME")
    host=$(printf '%s\n' "$enrolment" | sed -n 's/^Host \([^ ]*\) is enrolled.*/\1/p')
    [ -n "$host" ] || { echo "The host enrolment printed no host id." >&2; exit 1; }
    printf '%s\n' "$enrolment" | tail -n 1 | "$1/bin/journal-runner" enroll --journal "$2" --host "$host" --state "$1/state" >&2
    printf '%s\n' "$host" > "$1/host-id"
    echo "$host"
}

write_service() {
    local tool_path plist="$HOME/Library/LaunchAgents/$2.plist"
    tool_path=$(read_tool_path)
    mkdir -p "$HOME/Library/LaunchAgents"
    fill_template scripts/machine-host/service.plist label="$2" folder="$1" home="$HOME" path="$tool_path" > "$plist"
}

# The PATH the host's agents inherit: this shell's, with the folders of claude and gh first.
read_tool_path() {
    local claude gh
    claude=$(dirname "$(command -v claude)")
    gh=$(dirname "$(command -v gh)")
    echo "$claude:$gh:$PATH"
}

restart_service() {
    launchctl bootout "gui/$(id -u)/$1" 2>/dev/null || true
    launchctl bootstrap "gui/$(id -u)" "$HOME/Library/LaunchAgents/$1.plist"
}

main "$@"
