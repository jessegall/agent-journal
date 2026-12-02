#!/bin/sh
# The root-owned part controller of every agent image, run by the journal through Docker exec as root:
#   journal-part start <part key>    runs the part the journal wrote for the key in a scope of its own
#   journal-part cleanup <part key>   empties and removes the key's scope once its identity is proved
set -eu

CONTROL=/opt/journal/control
STATE=/run/journal-part
CHILD=/opt/journal/journal-part-child
GRACE_SECONDS=5
EMPTY_SECONDS=10

main() {
    local verb key
    verb=${1:-}
    key=$(check_key "${2:-}")
    check_environment
    case "$verb" in
        start) start_part "$key" ;;
        cleanup) clean_part "$key" ;;
        *) refuse "the verb is start or cleanup" ;;
    esac
}

refuse() {
    printf 'journal-part: %s\n' "$1" >&2
    exit 125
}

check_key() {
    case "$1" in
        '' | *[!0-9a-z]*) refuse "the part key is 26 lowercase letters and digits" ;;
    esac
    [ "${#1}" -eq 26 ] || refuse "the part key is 26 lowercase letters and digits"
    printf '%s\n' "$1"
}

# A loader or start-up variable inherited from the container could run code before any check here.
check_environment() {
    if env | grep -Eq '^(LD_[A-Z_]*|ENV|BASH_ENV|SHELLOPTS|PS4|IFS)='; then
        refuse "the inherited environment holds a loader or start-up variable"
    fi
}

start_part() {
    local key="$1"
    local scope="$CONTROL/part-$key"
    local work="$STATE/work/$key"
    check_control
    take_lock
    mkdir "$scope" || refuse "the scope exists already: a key is never reused"
    exec 9< "$scope"
    write_record "$key" "reserved $(scope_identity)"
    exec 8>&-
    prepare_pumps "$work"
    run_child "$key" "$work"
}

# Without a delegated control cgroup nothing could hold the part's processes, so no part starts.
check_control() {
    [ -f "$CONTROL/cgroup.procs" ] || refuse "the control folder is no delegated cgroup"
}

take_lock() {
    mkdir -p -m 0700 "$STATE/records" "$STATE/manifests" "$STATE/work"
    exec 8> "$STATE/lock"
    flock 8
}

scope_identity() {
    stat -L -c '%d %i' /proc/self/fd/9
}

write_record() {
    local key="$1"
    local line="$2"
    printf '%s\n' "$line" > "$STATE/records/$key.new"
    mv "$STATE/records/$key.new" "$STATE/records/$key"
}

# Each stream reaches the journal through tee and, beside it, its own digest and byte count, each waited for alone.
prepare_pumps() {
    local work="$1"
    mkdir -m 0700 "$work"
    mkfifo -m 0600 "$work/out" "$work/out-digest" "$work/out-count" "$work/err" "$work/err-digest" "$work/err-count"
}

run_child() {
    local key="$1"
    local work="$2"
    local spec="$STATE/specs/$key"
    local status=0 pumps=complete cleanup=clean pump
    sha256sum < "$work/out-digest" > "$work/out.sha" 9<&- & set -- "$!"
    wc -c < "$work/out-count" > "$work/out.bytes" 9<&- & set -- "$@" "$!"
    sha256sum < "$work/err-digest" > "$work/err.sha" 9<&- & set -- "$@" "$!"
    wc -c < "$work/err-count" > "$work/err.bytes" 9<&- & set -- "$@" "$!"
    tee "$work/out-digest" "$work/out-count" < "$work/out" 9<&- & set -- "$@" "$!"
    tee "$work/err-digest" "$work/err-count" < "$work/err" >&2 9<&- & set -- "$@" "$!"
    start_child "$spec" > "$work/out" 2> "$work/err" < /dev/null &
    wait "$!" || status=$?
    cleanup=$(clear_scope)
    for pump in "$@"; do
        wait "$pump" || pumps=failed
    done
    write_manifest "$key" "$work" "$status" "$pumps" "$cleanup"
    remove_scope "$key"
}

# The spec's values are read as bytes, never evaluated: each file ends in a marker dot that is cut off again.
start_child() {
    local spec="$1"
    local folder output argument file
    folder=$(spec_value "$spec/folder")
    output=$(spec_value "$spec/output")
    set --
    for file in "$spec"/arguments/*; do
        [ -f "$file" ] || refuse "the spec has no program"
        argument=$(spec_value "$file")
        set -- "$@" "$argument"
    done
    exec /bin/sh "$CHILD" "$folder" "$output" "$@"
}

spec_value() {
    local value
    value=$(cat "$1" && printf '.') || refuse "a value of the spec cannot be read"
    value=${value%.}
    case "$value" in
        *.) printf '%s' "${value%.}" ;;
        *) refuse "a value of the spec lacks its marker" ;;
    esac
}

is_populated() {
    grep -qx 'populated 1' /proc/self/fd/9/cgroup.events
}

# Every end leaves an empty scope: what is left running gets the grace to end, then the whole scope is killed.
clear_scope() {
    local waited=0
    while is_populated && [ "$waited" -lt "$GRACE_SECONDS" ]; do
        sleep 1
        waited=$((waited + 1))
    done
    if ! is_populated; then
        printf 'clean\n'
        return
    fi
    printf '1\n' > /proc/self/fd/9/cgroup.kill
    waited=0
    while is_populated && [ "$waited" -lt "$EMPTY_SECONDS" ]; do
        sleep 1
        waited=$((waited + 1))
    done
    if is_populated; then
        printf 'stuck\n'
    else
        printf 'killed\n'
    fi
}

write_manifest() {
    local key="$1"
    local work="$2"
    {
        printf 'status %s\n' "$3"
        printf 'stdout-bytes %s\n' "$(cat "$work/out.bytes")"
        printf 'stdout-sha256 %s\n' "$(cut -d ' ' -f 1 "$work/out.sha")"
        printf 'stderr-bytes %s\n' "$(cat "$work/err.bytes")"
        printf 'stderr-sha256 %s\n' "$(cut -d ' ' -f 1 "$work/err.sha")"
        printf 'pumps %s\n' "$4"
        printf 'cleanup %s\n' "$5"
    } > "$STATE/manifests/$key.new"
    mv "$STATE/manifests/$key.new" "$STATE/manifests/$key"
    rm -rf "$work"
}

# The scope is removed by its path only while that path is still the scope fd 9 opened.
remove_scope() {
    local key="$1"
    local scope="$CONTROL/part-$key"
    take_lock
    if is_populated || [ "$(stat -c '%d %i' "$scope")" != "$(scope_identity)" ]; then
        write_record "$key" "quarantined $(scope_identity)"
        exit 3
    fi
    rmdir "$scope"
    exec 9<&-
    write_record "$key" "removed"
}

clean_part() {
    local key="$1"
    local scope="$CONTROL/part-$key"
    local recorded
    take_lock
    recorded=$(cat "$STATE/records/$key" 2> /dev/null || printf 'missing')
    if [ "$recorded" = "removed" ]; then
        return
    fi
    [ -d "$scope" ] || refuse "the recorded scope is gone without its removal"
    exec 9< "$scope"
    if [ "$recorded" != "reserved $(scope_identity)" ] && [ "$recorded" != "quarantined $(scope_identity)" ]; then
        write_record "$key" "quarantined $(scope_identity)"
        exit 3
    fi
    printf '1\n' > /proc/self/fd/9/cgroup.kill
    [ "$(clear_scope)" != "stuck" ] || exit 3
    exec 8>&-
    remove_scope "$key"
}

main "$@"
