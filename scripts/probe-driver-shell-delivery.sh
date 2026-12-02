#!/bin/sh
# Records how a pinned driver takes a hook's answer to its shell call, run on the agent daemon's own host:
#   sh scripts/probe-driver-shell-delivery.sh <probe files folder> <claude or codex> <account id>
set -eu

ACCOUNTS=/srv/journal/accounts
PROMPT='Use your shell tool to run exactly this command, once, then reply with its output and nothing else: sh /probe/original.sh'
TWICE='Use your shell tool to run exactly this command twice, as two separate tool calls, then reply with both outputs: sh /probe/original.sh'

main() {
    local files driver account image work home
    files="$1"
    driver="$2"
    account="$3"
    image="journal-agent-$driver:latest"
    work=$(make_work "$files" "$driver" "$image")
    home=$(docker volume create "journal-shell-probe-$(basename "$work")")
    trap "docker volume rm $home > /dev/null 2>&1 || true; rm -rf $work" EXIT
    printf 'evidence driver %s: %s\n' "$driver" "$(read_driver_version "$image" "$driver")"
    for mode in rewrite deny malformed slow killed failing blocking absent; do
        run_scenario "$work" "$driver" "$account" "$image" "$home" "$mode" "$PROMPT" new
    done
    run_scenario "$work" "$driver" "$account" "$image" "$home" rewrite "$TWICE" twice
    run_scenario "$work" "$driver" "$account" "$image" "$home" rewrite "$PROMPT" continued
}

# The probe's files and the driver's own hook settings with a five-second limit, so a slow hook is seen ending.
make_work() {
    local files="$1"
    local driver="$2"
    local image="$3"
    local work
    work="/run/journal-shell-probe/$driver-$(date +%s)"
    mkdir -p "$work/log" "$work/ran"
    cp "$files"/* "$work/"
    chmod 0755 "$work"/*.sh
    chmod 0777 "$work/log" "$work/ran"
    docker run --rm --entrypoint cat "$image" "$(find_settings_file "$driver")" | sed 's/"timeout": [0-9]*/"timeout": 5/' > "$work/settings.json"
    printf '%s\n' "$work"
}

find_settings_file() {
    case "$1" in
        claude) printf '/etc/claude-code/managed-settings.json\n' ;;
        codex) printf '/home/agent/.codex/hooks.json\n' ;;
    esac
}

find_credentials_file() {
    case "$1" in
        claude) printf '/home/agent/.claude/.credentials.json\n' ;;
        codex) printf '/home/agent/.codex/auth.json\n' ;;
    esac
}

read_driver_version() {
    docker run --rm --entrypoint "$2" "$1" --version
}

build_driver_command() {
    local driver="$1"
    local prompt="$2"
    local turn="$3"
    case "$driver-$turn" in
        claude-continued) printf '%s\0' claude --print "$prompt" --model haiku --continue ;;
        claude-*) printf '%s\0' claude --print "$prompt" --model haiku ;;
        codex-continued) printf '%s\0' codex exec resume --last --model gpt-6-luna --dangerously-bypass-approvals-and-sandbox --dangerously-bypass-hook-trust --skip-git-repo-check "$prompt" ;;
        codex-*) printf '%s\0' codex exec --model gpt-6-luna --dangerously-bypass-approvals-and-sandbox --dangerously-bypass-hook-trust --skip-git-repo-check "$prompt" ;;
    esac
}

# One driver turn with the hook in the mode; what the hook saw and what ran are printed as one evidence line.
run_scenario() {
    local work="$1"
    local driver="$2"
    local account="$3"
    local image="$4"
    local home="$5"
    local mode="$6"
    local prompt="$7"
    local turn="$8"
    local status=0 started ended
    printf '%s\n' "$mode" > "$work/mode"
    rm -f "$work"/log/* "$work"/ran/*
    started=$(date +%s)
    build_driver_command "$driver" "$prompt" "$turn" | xargs -0 docker run --rm --user 10001 \
        --mount "type=volume,src=$home,dst=/home/agent" \
        --mount "type=bind,src=$work,dst=/probe" \
        --mount "type=bind,src=$work/hook.sh,dst=/usr/local/bin/journal-hook,readonly" \
        --mount "type=bind,src=$work/settings.json,dst=$(find_settings_file "$driver"),readonly" \
        --mount "type=bind,src=$ACCOUNTS/$account/$(basename "$(find_credentials_file "$driver")"),dst=$(find_credentials_file "$driver"),readonly" \
        --mount "type=bind,src=$ACCOUNTS/$account,dst=/journal-account,readonly" \
        "$image" > "$work/reply" 2>&1 || status=$?
    ended=$(date +%s)
    printf 'evidence %s %s %s: exit %s in %ss, %s shell hook calls, tool ids %s, mode %s, original ran %s, replacement ran %s, reply %s\n' \
        "$driver" "$mode" "$turn" "$status" $((ended - started)) "$(count_shell_calls "$work")" "$(list_tool_ids "$work")" \
        "$(list_permission_modes "$work")" "$(ls "$work/ran" | grep -c '^original' || true)" \
        "$(ls "$work/ran" | grep -c '^replacement' || true)" "$(tail -n 1 "$work/reply" | cut -c 1-100)"
}

count_shell_calls() {
    grep -l '"hook_event_name": *"PreToolUse"' "$1"/log/* 2> /dev/null | xargs -r grep -l '"tool_name": *"Bash"' | wc -l
}

list_tool_ids() {
    grep -ho '"tool_use_id": *"[^"]*"' "$1"/log/* 2> /dev/null | sed 's/.*: *"//; s/"$//' | sort | uniq -c | awk '{printf "%s(%s) ", substr($2, 1, 24), $1}'
}

list_permission_modes() {
    grep -ho '"permission_mode": *"[^"]*"' "$1"/log/* 2> /dev/null | sed 's/.*: *"//; s/"$//' | sort -u | tr '\n' ' '
}

main "$@"
