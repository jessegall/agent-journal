#!/bin/sh
# Shared by the updaters: the status file of the updates folder the journal reads.
#   . scripts/lib/update-status.sh

# One value of the status written before; nothing when it holds none: read_status_value <folder> <name>
read_status_value() {
    sed -n "s/^$2=//p" "$1/status" 2> /dev/null || :
}

# The status the journal reads: one name=value line each, written whole so a reader never sees half of it. The step,
# start, target commit and finish are written only when given, and further lines, such as an extension's, follow them:
#   write_status <folder> <installed> <newest> <running> <result> [step] [started] [target] [finished] [lines]
write_status() {
    local updated= reason=
    # Why an update failed stays with that result; a run for an extension gives its own lines.
    if [ "$4" = no ] && [ "$5" = failed ] && [ -z "${10:-}" ] && [ -z "$(read_status_value "$1" change)" ]; then
        reason=$(read_status_value "$1" reason)
    fi
    [ "${11:-}" != yes ] || updated=${9:-}
    if [ -z "$updated" ]; then
        updated=$(read_status_value "$1" updated)
    fi
    if [ -z "$updated" ] && [ "$(read_status_value "$1" result)" = updated ] &&
        [ -z "$(read_status_value "$1" change)" ]; then
        updated=$(read_status_value "$1" finished)
    fi
    {
        printf 'installed=%s\nnewest=%s\nrunning=%s\nresult=%s\n' "$2" "$3" "$4" "$5"
        print_value step "${6:-}"
        print_value started "${7:-}"
        print_value target "${8:-}"
        print_value finished "${9:-}"
        print_value updated "$updated"
        [ -z "${10:-}" ] || printf '%s\n' "${10}"
        print_value reason "$reason"
        # A running update writes this every second; a heartbeat that stopped means the updater did.
        print_value beat "$(date +%s)"
    } > "$1/status.new"
    mv -f "$1/status.new" "$1/status"
}

# The lines of a run for an extension, which the rounds after it keep: print_change_lines <folder>
print_change_lines() {
    sed -n -e '/^change=/p' -e '/^id=/p' -e '/^subject=/p' -e '/^reason=/p' -e '/^detail=/p' -e '/^back=/p' \
        -e '/^ran=/p' -e '/^times=/p' "$1/status" 2> /dev/null || :
}

print_value() {
    [ -z "$2" ] || printf '%s=%s\n' "$1" "$2"
}

# Keeps reporting the active step until its command exits.
wait_with_status() {
    local process=$1
    shift
    while kill -0 "$process" 2>/dev/null; do
        write_status "$@"
        sleep "${UPDATER_BEAT_SECONDS:-5}"
    done
    wait "$process"
}
