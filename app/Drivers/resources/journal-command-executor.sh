#!/bin/sh
# Runs one command of a shell line the journal rewrote and notes when it started and stopped, for the journal.
#   journal-command-executor [--detach | --unreported] <segment id> <program> [arguments...]
#   (JOURNAL_TOKEN in the environment; with --unreported the caller reports the start and the end, and the command never
#   sees the token)
# A token such as [[kind:01j...]] in an argument is filled in with the value the journal gives for it. What the command prints
# shows the token again, also for the secrets of the rest of the line, which JOURNAL_LINE_SECRETS names; the output of a segment
# that pipes on, with JOURNAL_LINE_PIPED, goes to the next one as it is. With JOURNAL_LINE_LITERAL no token is filled in.
# What ps, printenv and env print never shows the key of a run, also when it pipes on.
# The command and all it starts get the id as JOURNAL_SEGMENT, by which the journal finds what a stopped command left; the
# journal's docker gives it to what they start in a container too. JOURNAL_COMMANDS_FOLDER holds a file for each command
# that ran, by which the journal knows whose marks are its own.
set -u

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"
. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/journal-programs.sh"

SEGMENT_ID=
SECRETS_FOLDER=
IS_PIPED=${JOURNAL_LINE_PIPED:-no}
LINE_FOLDER=

main() {
    local segment code secrets=${JOURNAL_LINE_SECRETS:-} filled is_reported=yes code_file=${JOURNAL_CODE_FILE:-}
    local is_literal=${JOURNAL_LINE_LITERAL:-no} line="${JOURNAL_LINE:-}"
    if [ "$1" = --detach ]; then
        shift
        detach_session "$@"
    fi
    if [ "$1" = --unreported ]; then
        shift
        is_reported=no
    fi
    # The mark of a command that started this one is not for the programs this script uses.
    unset JOURNAL_LINE_SECRETS JOURNAL_LINE_PIPED JOURNAL_LINE_LITERAL JOURNAL_LINE JOURNAL_CODE_FILE JOURNAL_SEGMENT
    segment=$1
    SEGMENT_ID=$1
    shift
    leave_file
    add_programs
    [ "$is_literal" = yes ] || secrets="$secrets $(tokens_in "$@")"
    # Whether it names a secret: something is left behind its leading spaces.
    if [ -n "${secrets#"${secrets%%[! ]*}"}" ]; then
        trap 'rm -rf "$SECRETS_FOLDER"' EXIT
        trap 'exit 130' INT HUP TERM
        if read_secrets "$secrets" "$segment"; then
            for filled in "$@"; do
                filled=$(fill_in "$filled"; printf x)
                set -- "$@" "${filled%x}"
                shift
            done
        else
            # The command does not run, but its end is reported as any other.
            set -- false
            rm -rf "$SECRETS_FOLDER"
            SECRETS_FOLDER=
        fi
    fi
    if shows_environments "$@" && hide_run_keys; then
        IS_PIPED=no
    fi
    exec 4>&1
    LINE_FOLDER=${TMPDIR:-/tmp}/journal-line-$line
    if [ "$is_reported" = yes ] && join_line "$line"; then
        execute_command "$@"
        code=$?
        # Once the shell of the line is gone, the reporter puts the folder aside, as it may for a segment in the background.
        note "stop $SEGMENT_ID $$ $code" || {
            LINE_FOLDER=$LINE_FOLDER.over
            note "stop $SEGMENT_ID $$ $code"
        }
    elif [ "$is_reported" = yes ]; then
        code=$({ run_command "$@" | start_sender "$segment"; } 3>&1)
    else
        unset JOURNAL_TOKEN
        code=$({ run_command "$@" > /dev/null; } 3>&1)
    fi
    # For a process the code also stays in a file, which the journal reads when the report of the end did not reach it.
    [ -z "$code_file" ] || printf '%s\n' "${code:-130}" > "$code_file"
    exit "${code:-130}"
}

# Notes the start of this segment with those of its line, <id>.<process of its shell>; the first starts the line's reporter.
# It fails without a line, as for a process, and where no note can be left: a sender then reports the start and the stop.
#   join_line <line>
join_line() {
    local is_first=no
    case "$1" in '' | *[!0-9A-Za-z.]*) return 1 ;; esac
    if [ ! -d "$LINE_FOLDER" ] && mkdir -m 700 "$LINE_FOLDER" 2> /dev/null; then
        is_first=yes
    fi
    note "start $SEGMENT_ID $$" || return 1
    [ "$is_first" = no ] || start_reporter "${1##*.}"
}

# Adds a note to those of the line, and wakes its reporter; one short line is written whole, also when two segments write
# at once. The pipe is opened for reading too, so this never waits for a reporter.
note() {
    { printf '%s\n' "$1" >> "$LINE_FOLDER/notes"; } 2> /dev/null || return 1
    [ ! -p "$LINE_FOLDER/wake" ] || { printf '\n' 1<> "$LINE_FOLDER/wake"; } 2> /dev/null || :
}

# Starts the reporter in a session of its own, or else a process group, so it outlives a line that is ended with all it
# started. It keeps nothing of the line open, so nothing that reads the output or holds a lock waits for it.
start_reporter() (
    unset JOURNAL_SEGMENT
    cd / || return 0
    exec 3>&- 4>&- 5>&- 6>&- 7>&- 8>&- 9>&- < /dev/null > /dev/null 2>&1
    set -- sh "${0%/*}/journal-line-reporter" "$LINE_FOLDER" "$1"
    if command -v setsid > /dev/null; then
        setsid "$@" &
    else
        set -m
        "$@" &
    fi
)

# Leaves the file of the command. One that may not write there, such as in the sandbox of its driver, runs all the same;
# a colon in the place of the true would end this script then.
leave_file() {
    [ ! -d "${JOURNAL_COMMANDS_FOLDER:-}" ] || true 2> /dev/null > "$JOURNAL_COMMANDS_FOLDER/$SEGMENT_ID" || return 0
}

# The name of each token in the arguments: its kind and its id, as they stand in it.
tokens_in() {
    case "$*" in
        *'[['*:*']]'*) printf '%s\n' "$@" | grep -o '\[\[[a-z_]*:[0-9a-z]\{26\}]]' | tr -d '][' | sort -u | tr '\n' ' ' ;;
    esac
}

# Whether the command can print the environment of a program: ps, printenv, and env without a command of its own.
#   shows_environments <program> [arguments...]
shows_environments() {
    case "${1##*/}" in
        ps | printenv) return 0 ;;
        env) shift ;;
        *) return 1 ;;
    esac
    while [ $# -gt 0 ]; do
        case "$1" in -* | *=*) shift ;; *) return 1 ;; esac
    done
}

# Adds the edits that take a run's key out of what is printed: its own by value, and any other by the variable it stands in.
hide_run_keys() {
    if [ -z "$SECRETS_FOLDER" ]; then
        SECRETS_FOLDER=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
        trap 'rm -rf "$SECRETS_FOLDER"' EXIT
        trap 'exit 130' INT HUP TERM
    fi
    (
        umask 077
        printf 's/JOURNAL_TOKEN=[0-9A-Za-z]\{1,\}/JOURNAL_TOKEN=[[run key]]/g\n'
        case "${JOURNAL_TOKEN:-}" in
            '' | *[!0-9A-Za-z]*) ;;
            *) printf 's/%s/[[run key]]/g\n' "$JOURNAL_TOKEN" ;;
        esac
    ) >> "$SECRETS_FOLDER/edits"
}

# Keeps the value of each token the segment uses in a folder only this user can read, with the edits that turn a value into its token.
read_secrets() {
    local name origin
    SECRETS_FOLDER=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    read -r origin < "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}" || return 1
    (umask 077 && : > "$SECRETS_FOLDER/edits")
    for name in $1; do
        [ ! -f "$SECRETS_FOLDER/$name" ] || continue
        (umask 077 && fetch_value "$name" "$origin/line-tokens/${name%%:*}/${name#*:}" "$2") || return 1
        [ -f "$SECRETS_FOLDER/$name" ] || continue
        (umask 077 && sed 's|[][\\.*^$/]|\\&|g; s|^|s/|; s|$|/[['"$name"']]/g|' "$SECRETS_FOLDER/$name" >> "$SECRETS_FOLDER/edits")
        printf '\n' >> "$SECRETS_FOLDER/edits"
    done
}

# Keeps the value the address gives for the token. A mark the journal has no values for stays as it is; a value that is
# refused is not, and the words of the refusal are shown in place of the command. The bearer counts for this segment or
# process only.
fetch_value() {
    local status file="$SECRETS_FOLDER/$1"
    status=$(send_signed "${JOURNAL_TOKEN:-}" --max-time 20 --connect-timeout 5 --request POST \
        --header "Journal-Segment: $3" --output "$file" --write-out '%{http_code}' "$2")
    case "$status" in
        200) return 0 ;;
        404) rm -f "$file" && return 0 ;;
        403) { head -c 500 "$file" && echo; } >&2 ;;
        *) echo "The journal gave no value for [[$1]] just now, so the command did not run. Try it again." >&2 ;;
    esac
    return 1
}

# The argument with the value in the place of each token.
fill_in() {
    local text=$1 name
    for name in $(tokens_in "$text"); do
        [ -f "$SECRETS_FOLDER/$name" ] || continue
        while :; do
            case "$text" in
                *"[[$name]]"*) text="${text%%"[[$name]]"*}$(cat "$SECRETS_FOLDER/$name")${text#*"[[$name]]"}" ;;
                *) break ;;
            esac
        done
    done
    printf '%s' "$text"
}

# Shows the token in the place of each value, line by line as the command prints.
mask_secrets() {
    case "$(uname -s)" in
        Darwin) LC_ALL=C sed -l -f "$SECRETS_FOLDER/edits" ;;
        *) LC_ALL=C sed -u -f "$SECRETS_FOLDER/edits" ;;
    esac
}

# Starts the wrapper again in a session of its own where the machine has setsid, so a background segment outlives the
# process group of the line; without setsid it runs in the line's group.
detach_session() {
    if command -v setsid > /dev/null 2>&1; then
        exec setsid "$0" "$@"
    fi
}

# Runs the command as it was written, with the line's own output.
execute_command() {
    if [ -z "$SECRETS_FOLDER" ]; then
        JOURNAL_SEGMENT=$SEGMENT_ID "$@" >&4 3>&- 4>&-
    else
        run_masked "$@"
    fi
}

# Runs the command for a sender; its exit code goes to main first, then to the sender.
run_command() {
    local code
    execute_command "$@"
    code=$?
    [ -z "$code_file" ] || end_what_is_left > /dev/null 2>&1 3>&- 4>&-
    echo "$code" >&3
    echo "$code"
}

# Ends what a process left running, here and in containers, before its end is reported.
end_what_is_left() (
    JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-/usr/local/share/journal}
    [ -r "$JOURNAL_BUNDLE/lib/container-programs.sh" ] || return 0
    . "$JOURNAL_BUNDLE/lib/end-programs.sh"
    . "$JOURNAL_BUNDLE/lib/end-orphans.sh"
    . "$JOURNAL_BUNDLE/lib/container-programs.sh"
    end_until_gone "${JOURNAL_COMMANDS_FOLDER:-/nowhere}" "$SEGMENT_ID"
    end_orphans_here "${JOURNAL_COMMANDS_FOLDER%/commands}" "$SEGMENT_ID"
)

# Runs the command with its output through the mask, and ends once all of it was shown.
run_masked() {
    local code output errors
    mkfifo -m 600 "$SECRETS_FOLDER/output" "$SECRETS_FOLDER/errors"
    if [ "$IS_PIPED" = yes ]; then
        cat < "$SECRETS_FOLDER/output" >&4 3>&- &
    else
        mask_secrets < "$SECRETS_FOLDER/output" >&4 3>&- &
    fi
    output=$!
    mask_secrets < "$SECRETS_FOLDER/errors" >&2 3>&- 4>&- &
    errors=$!
    JOURNAL_SEGMENT=$SEGMENT_ID "$@" > "$SECRETS_FOLDER/output" 2> "$SECRETS_FOLDER/errors" 3>&- 4>&-
    code=$?
    wait "$output" "$errors"
    return "$code"
}

# Leaves the sender running by itself and without the command's output, so nothing that reads the output waits for it.
start_sender() {
    exec 5<&0 3>&- 4>&- > /dev/null 2>&1
    send_signals "$1" <&5 &
}

# Both addresses come from files the image or launcher writes, never from the agent's environment.
send_signals() {
    local address
    if read -r address < "${JOURNAL_SIGNALS_FILE:-/etc/journal/signals}"; then
        add_signals "$1" | socat - "TCP:$address,connect-timeout=2"
    elif read -r address < "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}"; then
        post_signals "$address/shell-segments/$1"
    fi
}

# Writes both signals on the one connection to the signals Redis, the second once the exit code is read.
add_signals() {
    local code
    printf 'AUTH agent signals\r\n'
    add_signal "$1" started 0
    read -r code && add_signal "$1" stopped "$code"
}

add_signal() {
    printf 'XADD signals MAXLEN ~ 10000 * token %s segment %s signal %s exitCode %s\r\n' \
        "${JOURNAL_TOKEN:-none}" "$1" "$2" "$3"
}

# Sends both signals as requests, from a terminal that cannot reach the signals Redis.
post_signals() {
    local code
    post_signal "$1" started 0
    read -r code && post_signal "$1" stopped "$code"
}

# A journal that is slow or away for a moment gets the signal again, as a command without a start in the journal runs
# unseen.
post_signal() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 5 --connect-timeout 2 --retry 3 --retry-connrefused --output /dev/null \
        --data "signal=$2&exitCode=$3&at=$(date +%s)" "$1"
}

main "$@"
