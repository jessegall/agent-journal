#!/bin/sh
# Waits beside a driver in a terminal until work waits for its agent, then reaches the driver the way its owner chose,
# or the driver's own way. One waits for each chat, until its driver ends, its folder goes or a windowless agent stops.
# Usage: wait-for-work.sh <driver> <chat folder> <project folder> [id of the driver, else its parent]
set -u

JOURNAL_BUNDLE=$(cd "$(dirname "$0")" && pwd)

. "$(dirname "$0")/lib/end-programs.sh"
. "$(dirname "$0")/lib/container-programs.sh"
. "$(dirname "$0")/lib/command-times.sh"
. "$(dirname "$0")/lib/processor-times.sh"
. "$(dirname "$0")/lib/machine-memory.sh"
. "$(dirname "$0")/lib/digest.sh"
. "$(dirname "$0")/lib/signed-request.sh"
. "$(dirname "$0")/lib/left-ends.sh"
. "$(dirname "$0")/lib/journal-updates.sh"
. "$(dirname "$0")/lib/headless.sh"
. "$(dirname "$0")/lib/running-chats.sh"
. "$(dirname "$0")/lib/machine-mark.sh"
. "$(dirname "$0")/lib/answer-headers.sh"
if [ -f "$JOURNAL_BUNDLE/lib/bundle-work.sh" ]; then
    . "$JOURNAL_BUNDLE/lib/private-paths.sh"
    . "$JOURNAL_BUNDLE/lib/branch-bundle.sh"
    . "$JOURNAL_BUNDLE/lib/bundle-parts.sh"
    . "$JOURNAL_BUNDLE/lib/bundle-work.sh"
fi

STOPPED_CODE=143
# The seconds between two readings of the processor time that the agent's programs use.
TIMES_SECONDS=60
# The seconds between two signs that keep the chat connected.
SIGN_SECONDS=30
# The seconds between two readings of the memory of this machine.
MEMORY_SECONDS=20
# The most ids of commands one request holds, as they go in a header.
COMMANDS_LIMIT=100
# A missed file change is picked up by the next full check.
FULL_POLL_SECONDS=30
# How often it asks while a line waits to be typed.
LINE_POLL_SECONDS=10
# The server releases an unchanged revision after 25 seconds. Allow time for the connection and the reply.
WORK_WAIT_SECONDS=25
WORK_TIMEOUT_SECONDS=27
# The priority a Mac gives a program that gives way, and all it starts. Another program has 31.
MAC_LOW_PRIORITY=20
# The journal can retry a line that did not start a turn after sixty seconds.
WAKE_RETRY_SECONDS=61
# The seconds without a key after which the program of a terminal may start again on another account.
RESTART_QUIET_SECONDS=10

main() {
    local driver="$1" folder="$2" driver_pid="${4:-$PPID}" root origin client_digest
    # An agent without a window has the waiter its launcher keeps. One a hook of its turn starts would wait for the end of
    # the turn that waits for that hook.
    [ "${JOURNAL_HEADLESS:-}" != yes ] || [ -n "${4:-}" ] || exit 0
    root=$(real_folder "${3:-}")
    load_wake_file "$driver" || exit 0
    origin=$(read_origin) || exit 0
    acquire_wake_lock "$folder" || exit 0
    # shellcheck disable=SC2064
    trap "release_lock '$folder'" EXIT
    client_digest=$(print_client_digest "$JOURNAL_BUNDLE")
    LOW_PRIORITY=$(! is_put_back "$driver_pid" || echo yes)
    # Which machine this is stays the same for as long as the waiter runs.
    MACHINE_LINES=$(! command -v print_machine_mark_line > /dev/null || print_machine_mark_line "$origin")
    renew_display
    ! command -v renew_settings > /dev/null || renew_settings "$folder" || :
    rm -f "$folder/question-open" "$folder/question-ended" "$folder/files-repaired"
    wait_for_work "$origin" "$folder" "$root" "$driver_pid" "$client_digest" "$@"
}

# Renews the connection, measures what the agent uses and takes the work that waits, until the driver ends:
#   wait_for_work <origin> <chat folder> <project folder> <driver id> <client digest> <own arguments>
wait_for_work() {
    local origin="$1" folder="$2" root="$3" driver_pid="$4" client_digest="$5"
    local response="$2/wake.response" delay=2 signal= poll_fast=no times_reader=
    local last_sign=0 last_times=0 last_memory=0 last_poll=0 next_probe=0 wake_retry=0
    local now=0 status live times memory takes_wake interval revision knows_time=no updates wait before
    shift 5
    updates=$(print_updates_folder "$origin")
    while is_waiting_for "$driver_pid" "$folder"; do
        [ "$knows_time" = yes ] || now=$(date +%s)
        knows_time=no
        poke_headless
        ! follow_question "$folder" || last_sign=0
        ! follow_update_answer || last_sign=0
        if is_due "$now" "$last_sign" "$SIGN_SECONDS"; then
            sign_connection "$origin" "$folder" "$client_digest"
            last_sign=$now
            take_sign_reply "$origin" "$folder/sign.headers" "$client_digest"
        fi

        if [ "$wake_retry" -eq 0 ] && { [ -f "$folder/files-repaired" ] || has_newer_files "$updates" ||
            has_newer_files "${JOURNAL_BUNDLE%/*}"; }; then
            take_newer_files "$times_reader" "$origin" "$@"
        fi

        # A waiting line leaves room only for process work and interrupts.
        takes_wake=yes
        ! has_line_to_type || takes_wake=no
        # Sooner while a line waits, and soonest while the journal asks to follow a process. It takes a process for lost
        # only after 90 seconds, and the signal says at once when one has to start or stop.
        interval=$FULL_POLL_SECONDS
        [ "$takes_wake" = yes ] || interval=$LINE_POLL_SECONDS
        [ "$poll_fast" != yes ] || interval=2

        if [ -n "$signal" ] && [ "$now" -ge "$next_probe" ] && ! is_due "$now" "$last_poll" "$interval" &&
            { [ "$wake_retry" -eq 0 ] || [ "$now" -lt "$wake_retry" ]; }; then
            wait=$((interval - (now - last_poll)))
            [ "$wait" -lt "$WORK_WAIT_SECONDS" ] || wait=$WORK_TIMEOUT_SECONDS
            if [ "$wake_retry" -gt 0 ] && [ "$((wake_retry - now))" -lt "$wait" ]; then
                wait=$((wake_retry - now))
            fi
            before=$now
            # The opaque key is enough for this request. A shorter deadline keeps process work checks on schedule.
            status=0
            revision=$(curl -q -sf -m "$wait" --max-redirs 0 --write-out ' %{time_total}' \
                "$origin/hooks/journal/terminal-work/${signal%:*}?after=${signal#*:}") || status=$?
            add_waited_time "$revision"
            knows_time=yes
            # An older server may serve the unchanged file without holding the request.
            if [ "$status" -eq 0 ] && [ "${revision%% *}" = "${signal#*:}" ] && [ "$now" -eq "$before" ]; then
                sleep 1
                now=$((now + 1))
                continue
            fi
            case "$status" in 0 | 28) ;; *) next_probe=$((now + FULL_POLL_SECONDS)) ;; esac
            is_waiting_for "$driver_pid" "$folder" || return 0
        fi

        if is_due "$now" "$last_times" "$TIMES_SECONDS"; then
            if ! is_reading_times "$times_reader" && { has_processes "$folder" || has_commands "$folder"; }; then
                keep_times "$folder" "$driver_pid" &
                times_reader=$!
            fi
            last_times=$now
            report_left_ends "$origin" "$folder"
            check_commands "$origin" "$folder"
            if command -v exchange_branch_bundles > /dev/null 2>&1; then
                exchange_branch_bundles "$origin" "$folder" "$root" &
            fi
        fi
        times=$(take_times "$folder")
        memory=
        if is_due "$now" "$last_memory" "$MEMORY_SECONDS"; then
            memory=$(machine_memory)
            last_memory=$now
        fi

        last_poll=$now
        [ "${JOURNAL_HEADLESS:-}" != yes ] || gather_usage "$folder"
        knows_time=no
        live=$(live_processes "$folder")
        status=$(post_with_token "$origin/hooks/journal/processes" "$response" "$response.headers" \
            "$live" "$times" "$takes_wake" "$(live_commands "$folder")" "$memory" "$client_digest" \
            "$folder/usage.sending") || status=000
        case "$status" in
            200 | 204) rm -f -- "$folder/usage.sending" ;;
            401 | 403 | 404) mark_disconnected "$folder"; exit 0 ;;
            *) signal=; sleep "$delay"; delay=$(longer_delay "$delay"); continue ;;
        esac

        find_signal_offer "$response.headers"
        signal=$SIGNAL_OFFER
        take_waiting_starts "$response.headers"
        take_leave "$response.headers" "$folder"
        ! take_account_change "$response.headers" "$folder" "$driver_pid" || exit 0
        poll_fast=no
        [ -z "$signal" ] || ! asks_fast_polls "$response.headers" || poll_fast=yes
        take_interrupt "$response.headers" "$folder"
        take_update_question "$response.headers"
        keep_container_memory "$response.headers" "$folder"
        keep_journal_start "$response.headers" "$folder"
        [ "$now" -lt "$wake_retry" ] || wake_retry=0
        if [ "$status" = 200 ]; then
            take_reply "$origin" "$folder" "$response" "$root"
            [ ! -s "$response.line" ] || wake_retry=$(( $(date +%s) + WAKE_RETRY_SECONDS ))
        fi

        delay=2
        if [ -z "$signal" ] || [ "$now" -lt "$next_probe" ]; then
            sleep "$delay"
        fi
    done
}

# Whether the driver still runs and, for an agent without a window, that agent is still wanted:
#   is_waiting_for <driver id> <chat folder>
is_waiting_for() {
    is_driver_running "$1" && [ -d "$2" ] || return 1
    [ "${JOURNAL_HEADLESS:-}" != yes ] || is_subagent_wanted "$2"
}

# Writes a line to the pipe an agent without a window reads while it rests, when a line or a move waits for it, and ends
# what a turn that is over left running.
poke_headless() {
    [ "${JOURNAL_HEADLESS:-}" = yes ] || return 0
    if has_line_to_type || is_snapshot_pending; then
        end_open_turn "${JOURNAL_DISPLAY_FOLDER%/*}"
    elif ! is_left_idle "${folder:-}"; then
        return 0
    fi
    wake_headless
}

# Writes a line to the pipe an agent without a window reads, while it rests and during its turn.
wake_headless() {
    [ "${JOURNAL_HEADLESS:-}" = yes ] && [ -p "${JOURNAL_DISPLAY_FOLDER:-}/wake" ] || return 0
    printf '\n' 1<> "$JOURNAL_DISPLAY_FOLDER/wake"
}

# Whether this run on a connected machine has still to send its work before it moves.
is_snapshot_pending() {
    [ -f "${JOURNAL_MACHINE_RUN:-}/snapshot-requested" ] && [ ! -f "$JOURNAL_MACHINE_RUN/move-snapshot-sent" ]
}

# Whether so many seconds went by since the last time: is_due <now> <last time> <seconds>
is_due() {
    [ $(( $1 - $2 )) -ge "$3" ]
}

# Whether the reader of the processor times still runs: is_reading_times <its id, empty before the first>
is_reading_times() {
    [ -n "$1" ] && kill -0 "$1" 2> /dev/null
}

# Whether a process of the chat left a file that says it runs, ended or could not be ended: has_processes <chat folder>
has_processes() {
    local file
    for file in "$1"/processes/*.log.runner "$1"/processes/*.log.pid "$1"/processes/*.log.exit \
        "$1"/processes/*.log.left; do
        [ ! -f "$file" ] || return 0
    done
    return 1
}

# Whether a command of the chat may still run: has_commands <chat folder>
has_commands() {
    local file
    for file in "$1"/commands/*; do
        [ ! -f "$file" ] || return 0
    done
    return 1
}

# Moves the clock on by the seconds curl waited, which it prints behind its answer, or reads the clock without them. The
# parts of a second that are left out never add up, as the clock is read again in each full round:
#   add_waited_time <what curl printed>
add_waited_time() {
    local waited=
    case "$1" in *' '*) waited=${1##* } && waited=${waited%%.*} ;; esac
    case "$waited" in
        '' | *[!0-9]*) now=$(date +%s) ;;
        *) now=$((now + waited)) ;;
    esac
}

# Whether the answer asks to look at the processes often: asks_fast_polls <headers>
asks_fast_polls() {
    find_header "$1" '[Jj]ournal-[Pp]oll-[Pp]rocesses:'
    [ "$HEADER" = yes ]
}

# Whether the folder of clients names another one than this as the newest: has_newer_files <folder of the clients>
has_newer_files() {
    local newest=
    [ -f "$1/current" ] && read -r newest < "$1/current" || return 1
    [ -n "$newest" ] && [ "$1/$newest" != "$JOURNAL_BUNDLE" ]
}

# Goes on as the waiter of the newest client for this journal when that is another than this one's, or when its own files
# were repaired, so a terminal that stays open works with the files of the journal without a restart:
#   take_newer_files <times reader> <origin> <driver> <chat folder> <project folder>
take_newer_files() {
    local newest granted
    newest=$(print_newest_client "$2" "$JOURNAL_BUNDLE") || return 0
    ! granted=$(print_granted_client "$2") || newest=$granted
    [ "$newest" != "$JOURNAL_BUNDLE" ] || [ -f "$4/files-repaired" ] || return 0
    [ -f "$newest/wait-for-work.sh" ] || return 0
    # An older waiter writes no line to the pipe, so an agent without a window would never wake.
    [ "${JOURNAL_HEADLESS:-}" != yes ] || grep -qs poke_headless "$newest/wait-for-work.sh" || return 0
    [ -z "$1" ] || kill "$1" 2> /dev/null
    shift 2
    release_lock "$2"
    exec sh "$newest/wait-for-work.sh" "$@"
}

# Has the display around the driver go on with the lines of this client, when it runs those of another one. The name is
# written whole before the display can see it.
renew_display() {
    can_renew_display && [ "$(cat "$JOURNAL_DISPLAY_FOLDER/client")" != "$JOURNAL_BUNDLE" ] || return 0
    printf '%s\n' "$JOURNAL_BUNDLE" > "$JOURNAL_DISPLAY_FOLDER/newer-client.next"
    mv "$JOURNAL_DISPLAY_FOLDER/newer-client.next" "$JOURNAL_DISPLAY_FOLDER/newer-client"
}

# Whether the display can take newer lines while it runs: it then names its client, as one of an older client does not.
can_renew_display() {
    is_behind_display && [ -s "$JOURNAL_DISPLAY_FOLDER/client" ]
}

# Fetches the files of the journal, and notes it in the chat folder when they are this waiter's own that had changed:
# fetch_newer_files <origin> <digest> <chat folder>
fetch_newer_files() {
    fetch_client "$1" "${JOURNAL_TOKEN:-}" "$1/hooks/journal/client-files" "$2" "$JOURNAL_BUNDLE" || return 0
    [ "$2" != "${JOURNAL_BUNDLE##*/}" ] || : > "$3/files-repaired"
}

# Does what the answer to a sign asks: fetches the files the journal has now, beside this waiter, and has the display ask
# the user whether this terminal may do that by itself: take_sign_reply <origin> <headers> <digest of its own files>
take_sign_reply() {
    local digest answered
    find_header "$2" '[Jj]ournal-[Cc]lient-[Dd]igest:'
    digest=$HEADER
    if [ -n "$3" ] && [ -n "$digest" ] && [ "$digest" != "$3" ] && updates_by_itself "$1"; then
        fetch_newer_files "$1" "$digest" "${2%/*}" > /dev/null 2>&1 &
    elif [ -n "$3" ] && [ -n "$digest" ] && answered=$(read_update_answer once); then
        # The yes is for those files alone, so one for files the journal no longer has, or that are here, is done.
        if [ "$answered" = "$digest" ] && [ "$digest" != "$3" ]; then
            UPDATE_YES=$answered fetch_newer_files "$1" "$digest" "${2%/*}" > /dev/null 2>&1 &
        else
            rm -f "$JOURNAL_DISPLAY_FOLDER/update-once"
        fi
    fi
    take_update_question "$2"
}

# The digest its user answered Update or Not now for; fails without one: read_update_answer <once or refused>
read_update_answer() {
    local answered=
    [ -n "${JOURNAL_DISPLAY_FOLDER:-}" ] && [ -f "$JOURNAL_DISPLAY_FOLDER/update-$1" ] || return 1
    read -r answered < "$JOURNAL_DISPLAY_FOLDER/update-$1" || :
    is_client_digest "$answered" && printf '%s\n' "$answered"
}
# Whether its user just answered the question about newer files, which the journal gets at once.
follow_update_answer() {
    [ -n "${JOURNAL_DISPLAY_FOLDER:-}" ] && [ -e "$JOURNAL_DISPLAY_FOLDER/update-answered" ] || return 1
    rm -f "$JOURNAL_DISPLAY_FOLDER/update-answered"
}

# The files its user allowed once, when they are here: print_granted_client <origin>
print_granted_client() {
    local client answered
    answered=$(read_update_answer once) || return 1
    client=$(print_updates_folder "$1")/$answered
    [ -f "$client/wait-for-work.sh" ] && printf '%s\n' "$client"
}

# Leaves the question whether this terminal updates by itself for the display, when the answer of the journal brings it:
# take_update_question <headers>
take_update_question() {
    find_header "$1" '[Jj]ournal-[Aa]sks-[Uu]pdates:'
    if [ "$HEADER" = yes ] && asks_updates; then
        find_header "$1" '[Jj]ournal-[Cc]lient-[Dd]igest:'
        printf '%s\n' "$HEADER" > "$JOURNAL_DISPLAY_FOLDER/ask-updates"
    fi
    leave_menu_choice "$1"
}

# Leaves what the journal chose for the menu the driver waits on for the display to press, once there is a choice; it is
# written whole before the display can see it: leave_menu_choice <headers>
leave_menu_choice() {
    find_header "$1" '[Jj]ournal-[Mm]enu-[Cc]hoice:'
    case "$HEADER" in '' | *' wait') return 0 ;; esac
    waits_on_menu || return 0
    printf '%s\n' "$HEADER" > "$JOURNAL_DISPLAY_FOLDER/menu-choice.next"
    mv -f "$JOURNAL_DISPLAY_FOLDER/menu-choice.next" "$JOURNAL_DISPLAY_FOLDER/menu-choice"
}

# Whether the display around the driver waits for the journal to choose a line of a menu.
waits_on_menu() {
    is_behind_display && [ -s "$JOURNAL_DISPLAY_FOLDER/menu-waits" ]
}

# Whether the display around the driver can show the question about updates.
asks_updates() {
    is_behind_display && [ "${JOURNAL_DISPLAY_ASKS_UPDATES:-}" = yes ] && [ "${JOURNAL_HEADLESS:-}" != yes ]
}

# Whether the display shows that question and notifies the journal when it does, as one of an older client does not.
tells_update_question() {
    asks_updates && [ "${JOURNAL_DISPLAY_TELLS_QUESTION:-}" = yes ]
}

# Keeps how many bytes one container of the agent may use, for the journal's docker: <headers> <folder>
keep_container_memory() {
    local kept=''
    find_header "$1" '[Jj]ournal-[Cc]ontainer-[Mm]emory:'
    case "$HEADER" in '' | *[!0-9]*) return 0 ;; esac
    { read -r kept < "$2/container-memory"; } 2> /dev/null || :
    [ "$HEADER" != "$kept" ] || return 0
    printf '%s\n' "$HEADER" > "$2/container-memory.new"
    mv -f "$2/container-memory.new" "$2/container-memory"
}

# Starts the agents of closed terminals that wait for this machine, when the answer says there are: <headers>
take_waiting_starts() {
    find_header "$1" '[Jj]ournal-[Ww]aiting-[Ss]tarts:'
    [ "$HEADER" = yes ] && [ -z "${JOURNAL_MACHINE_RUN:-}" ] && [ -f "$JOURNAL_BUNDLE/take-starts.sh" ] || return 0
    find_header "$1" '[Jj]ournal-[Ss]tarts-[Nn]oted:'
    sh "$JOURNAL_BUNDLE/take-starts.sh" "$HEADER" > /dev/null 2>&1 < /dev/null &
}

# Has an agent without a window end after its turn, when a terminal asks for its chat: <headers> <chat folder>
take_leave() {
    find_header "$1" '[Jj]ournal-[Ll]eave:'
    [ "$HEADER" = yes ] && [ "${JOURNAL_HEADLESS:-}" = yes ] && [ ! -e "$2/leaving" ] || return 0
    : > "$2/leaving"
    wake_headless
}

# Ends the driver when the journal lets this terminal start again on another account; the journal command around it goes on
# in the same chat with the code of the answer. Fails without such an answer: take_account_change <headers> <chat folder>
# <driver id>
take_account_change() {
    find_header "$1" '[Jj]ournal-[Cc]hange-[Aa]ccount:'
    case "$HEADER" in '' | *[!0-9A-Za-z:]* | :* | *: | *:*:*) return 1 ;; *:*) ;; *) return 1 ;; esac
    can_start_again && ! is_typed_in || return 1
    (umask 077 && printf '%s\n' "$HEADER" > "$2/restart") || return 1
    if is_behind_display; then
        : > "$JOURNAL_DISPLAY_FOLDER/disconnected"
    else
        kill -TERM "$3" 2> /dev/null
    fi
}

# Whether the journal command around the driver starts it again, which one of an older client does not.
can_start_again() {
    [ "${JOURNAL_HEADLESS:-}" != yes ] && [ -n "${JOURNAL_LAUNCHER_PID:-}" ]
}

# Whether the user typed something lately, or left a text that was not sent.
is_typed_in() {
    local last=0
    is_behind_display || return 1
    [ ! -s "$JOURNAL_DISPLAY_FOLDER/unsent" ] && [ ! -s "$JOURNAL_DISPLAY_FOLDER/held" ] || return 0
    { read -r last < "$JOURNAL_DISPLAY_FOLDER/last-key"; } 2> /dev/null || :
    [ $(($(date +%s) - ${last:-0})) -lt "$RESTART_QUIET_SECONDS" ]
}

# The driver's wake file beside this script says how to reach it; a driver without one is not waited for.
load_wake_file() {
    local file
    file="$(dirname "$0")/lib/wake/$1.sh"
    [ -f "$file" ] || return 1
    # shellcheck disable=SC1090
    . "$file"
}

# A lock folder holds the waiter's process id; a lock whose waiter is gone is taken over.
acquire_wake_lock() {
    local lock holder
    lock="$1/wake.lock"
    if mkdir "$lock" 2> /dev/null; then
        printf '%s\n' "$$" > "$lock/pid"
        return 0
    fi
    holder=$(cat "$lock/pid" 2> /dev/null)
    [ -n "$holder" ] && kill -0 "$holder" 2> /dev/null && return 1
    rm -rf "$lock"
    mkdir "$lock" 2> /dev/null || return 1
    printf '%s\n' "$$" > "$lock/pid"
}

release_lock() {
    rm -rf "$1/wake.lock" "$1/sign.headers" "$1/wake.response" "$1/wake.response.headers" "$1/wake.response.line" \
        "$1/processor-times" "$1/processor-times.next" "$1/commands-turn"
}

# The journal refused the chat's token while the driver runs, so it ended the chat's run: the journal command shows
# the disconnected screen once the driver stops, and the display around the driver stops it at once.
mark_disconnected() {
    : > "$1/disconnected"
    [ -z "${JOURNAL_DISPLAY_FOLDER:-}" ] || : > "$JOURNAL_DISPLAY_FOLDER/disconnected"
}

is_driver_running() {
    kill -0 "$1" 2> /dev/null
}

# The processes whose runner or command still lives or whose end still has to be reported, and the parts of shell lines
# that could not be ended, as ids=<id>,<id>, so the journal ends those whose end never reached it.
live_processes() {
    local file pid ids
    ids=''
    for file in "$1"/processes/*.log.exit; do
        [ ! -f "$file" ] || { file=${file##*/} && ids="$ids,${file%.log.exit}"; }
    done
    for file in "$1"/processes/*.log.runner "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        pid=''
        { read -r pid < "$file"; } 2> /dev/null || :
        [ -n "$pid" ] && kill -0 "$pid" 2> /dev/null || continue
        file=${file##*/}
        ids="$ids,${file%.log.*}"
    done
    for file in "$1"/processes/*.log.left; do
        [ ! -f "$file" ] || { file=${file##*/} && ids="$ids,${file%.log.left}"; }
    done
    printf 'ids=%s\n' "${ids#,}"
}

# The commands of the chat of which something may still run, as ids=<id>,<id>: each has its file until the look of every
# minute found nothing of it. Nothing when they are too many for a header.
live_commands() {
    local file ids='' count=0
    [ -d "$1/commands" ] || return 0
    for file in "$1"/commands/*; do
        [ -f "$file" ] || continue
        # The records of a command have more behind its id.
        case "${file##*/}" in *.*) continue ;; esac
        ids="$ids,${file##*/}"
        count=$((count + 1))
    done
    [ "$count" -gt "$COMMANDS_LIMIT" ] || printf 'ids=%s\n' "${ids#,}"
}

# Reads the processor times beside the waiter, as Docker may take long to answer: keep_times <chat folder> <driver id>
keep_times() {
    processor_times "$1" "$2" > "$1/processor-times.next" 2> /dev/null
    mv -f "$1/processor-times.next" "$1/processor-times" 2> /dev/null
}

# Prints the times that were read since the last request, once.
take_times() {
    local times=''
    [ -f "$1/processor-times" ] || return 0
    read -r times < "$1/processor-times" || :
    printf '%s\n' "$times"
    rm -f -- "$1/processor-times"
}

# Looks beside the waiter whether a command that ended left something running, and tries again to end the parts of shell
# lines that still ran after their stop. One look serves all chats, so this waiter leaves it when another one looked
# since its own last turn: check_commands <origin> <chat folder>
check_commands() {
    local file parts='' chats=${2%/*} looked=yes looks=no
    forget_lost_runners "$2"
    for file in "$2"/processes/*.log.left; do
        [ ! -f "$file" ] || { file=${file##*/} && parts="$parts ${file%.log.left}"; }
    done
    [ -z "$parts" ] || stop_parts "$1" "$parts" "$2" &
    # The last turn of this waiter says whether it looked then, as its own look is no reason to leave this one.
    [ ! -f "$2/commands-turn" ] || read -r looked < "$2/commands-turn" || :
    if [ "$looked" = yes ] || [ ! "$chats/.commands-checked" -nt "$2/commands-turn" ]; then
        looks=yes
        sh "$JOURNAL_BUNDLE/end-commands.sh" --check "$chats" "$1" > /dev/null 2>&1 &
    fi
    echo "$looks" > "$2/commands-turn"
}

# Takes the process id of a runner away when another program has it now, such as after the machine was started again.
forget_lost_runners() {
    local file processes
    processes=
    for file in "$1"/processes/*.log.runner; do
        [ -f "$file" ] || continue
        [ -n "$processes" ] || processes=$(list_processes)
        # A list without this script itself is not whole, so it does not show that a runner is gone.
        [ -n "$(parent_of "$processes" "$$")" ] || return 0
        printf '%s\n' "$processes" | grep "^$(cat "$file") .*run-process\.sh" > /dev/null ||
            rm -f -- "$file" "${file%.runner}.pid"
    done
}

# The folder without links in its path; nothing for one that is not there.
real_folder() {
    [ -z "$1" ] || (cd -P -- "$1" 2> /dev/null && pwd -P)
}

# An interrupt that comes with process work reaches a driver at work, also while a line still waits for it.
take_interrupt() {
    find_header "$1" '[Jj]ournal-[Ww]ake-[Ww]ay:'
    [ "$HEADER" = interrupt ] || return 0
    [ "$(read_wake_way "$1" "$2")" != interrupt ] || leave_interrupt_for_display
}

# Keeps beside the chats when the journal started, for the look that says after a restart what still runs. It starts
# no program: keep_journal_start <headers> <chat folder>
keep_journal_start() {
    local name value kept=''
    while IFS=' ' read -r name value; do
        case "$name" in [Jj]ournal-[Ss]tarted-[Aa]t:) break ;; esac
        value=''
    done < "$1"
    value=${value%%[!0-9]*}
    [ -n "$value" ] || return 0
    { read -r kept < "${2%/*}/.journal-started"; } 2> /dev/null || :
    [ "$value" -gt "${kept:-0}" ] || return 0
    printf '%s\n' "$value" > "${2%/*}/.journal-started"
}

# Process work runs beside the waiter and wake lines go to the driver.
take_reply() {
    local parts
    stop_processes "$2" "$3"
    parts=$(HOME=/dev/null jq -r '.segments // [] | .[]' "$3")
    [ -z "$parts" ] || stop_parts "$1" "$parts" "$2" &
    start_processes "$1" "$2" "$3" "$4"
    HOME=/dev/null jq -rj '.line // empty' "$3" > "$3.line"
    [ ! -s "$3.line" ] || wake_driver "$(read_wake_way "$3.headers" "$2")" "$2" "$3.line"
}

# Every command runs in the project folder the waiter was started for:
# start_processes <origin> <chat folder> <reply> <project folder>
start_processes() {
    local count index process key command is_external keeps_place
    count=$(HOME=/dev/null jq '.starts | length' "$3")
    index=0
    while [ "$index" -lt "$count" ]; do
        read -r process is_external keeps_place << EOF
$(HOME=/dev/null jq -r ".starts[$index] | \"\(.process) \(.isExternal // false) \(.keepsPlace // false)\"" "$3")
EOF
        key=$(HOME=/dev/null jq -r ".starts[$index].key" "$3")
        command=$(HOME=/dev/null jq -r ".starts[$index].command" "$3")
        printf '%s\n' "$key" |
            sh "$(dirname "$0")/run-process.sh" "$1" "$2" "$process" "$command" "$4" "$is_external" "$keeps_place" \
                > /dev/null 2>&1 &
        index=$(( index + 1 ))
    done
}

# A stopped process ends with everything it started; its runner then reports its end. One whose runner has not started
# it yet finds the stop when it does, and never runs.
stop_processes() {
    local process pid
    mkdir -p "$1/processes"
    for process in $(HOME=/dev/null jq -r '.stops[]' "$2"); do
        : > "$1/processes/$process.log.stop"
        pid=$(cat "$1/processes/$process.log.pid" 2> /dev/null) || continue
        end_tree "$pid"
    done
    return 0
}

# Ends the parts of the agent's own shell lines the journal names, also in the containers they reached. Once nothing of a
# part runs, its end is reported in its place. One that still runs is kept among the live processes and tried again;
# the journal gets nothing of one Docker does not answer for. stop_parts <origin> <parts> <chat folder>
stop_parts() {
    local part outcome
    mkdir -p "$3/processes"
    for part in $2; do
        outcome=1
        if end_part "$part"; then
            end_in_containers "$3/commands" "$part"
            outcome=$?
        fi
        case "$outcome" in
            0) rm -f -- "$3/processes/$part.log.left"; report_part_stopped "$1" "$part" ;;
            1) : > "$3/processes/$part.log.left" ;;
            *) rm -f -- "$3/processes/$part.log.left" ;;
        esac
    done
    return 0
}

report_part_stopped() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 10 --connect-timeout 5 --output /dev/null \
        --data "signal=stopped&exitCode=$STOPPED_CODE&at=$(date +%s)" "$1/shell-segments/$2"
}

post_with_token() {
    {
        [ -z "${4:-}" ] || printf 'header = "Journal-Live-Processes: %s"\n' "$4"
        [ -z "${5:-}" ] || printf 'header = "Journal-Processor-Times: %s"\n' "$5"
        if [ -n "${6:-}" ]; then
            printf 'header = "Journal-Takes-Wake: %s"\n' "$6"
            printf 'header = "Journal-Work-Signal: yes"\n'
        fi
        [ -z "${7:-}" ] || printf 'header = "Journal-Live-Commands: %s"\n' "$7"
        [ -z "${8:-}" ] || printf 'header = "Journal-Machine-Memory: %s"\n' "$8"
        printf 'header = "Journal-Takes-Interrupts: yes"\n'
        print_priority_line "${2%/*}"
        [ -z "$MACHINE_LINES" ] || printf '%s\n' "$MACHINE_LINES"
        ! can_start_again || printf 'header = "Journal-Restarts: %s"\n' "$(is_typed_in && echo typing || echo yes)"
        ! types_settings || printf 'header = "Journal-Takes-Settings: yes"\n'
        ! tells_update_question || printf 'header = "Journal-Takes-Update-Question: yes"\n'
        [ -z "${9:-}" ] || printf 'header = "Journal-Client-Digest: %s"\n' "$9"
        [ ! -s "${10:-}" ] || printf 'data-urlencode = "usage@%s"\n' "${10}"
    } | send_signed_lines "${JOURNAL_TOKEN:-}" --max-time 30 --connect-timeout 10 --request POST \
        --dump-header "${3:-/dev/null}" --output "$2" --write-out '%{http_code}' "$1"
}

# Whether the program stands behind the others of the user. That never changes while it runs: is_put_back <process id>
is_put_back() {
    local nice='' priority=''
    read -r nice priority << EOF
$(ps -o nice=,pri= -p "$1" 2> /dev/null)
EOF
    case "$nice" in [1-9]*) return 0 ;; esac
    [ "$(uname -s)" = Darwin ] && [ "${priority:-$((MAC_LOW_PRIORITY + 1))}" -le "$MAC_LOW_PRIORITY" ]
}

# The line that reports a low priority. An agent without a window rests once it had a turn and nothing of it runs, so its
# program can end and start again: print_priority_line <chat folder>
print_priority_line() {
    local state=busy
    [ "$LOW_PRIORITY" = yes ] || return 0
    if [ "${JOURNAL_HEADLESS:-}" = yes ] && [ "$1/session" -nt "$1/headless" ] && ! is_waited_on "$1"; then
        state=rests
    fi
    printf 'header = "Journal-Low-Priority: %s"\n' "$state"
}

# Follows whether the driver asks its user something, by a file in the display folder; ends with 0 once that is over, also
# after Escape, for which there is no hook. The chat folder keeps that it asked and that it ended: <chat folder>
follow_question() {
    if [ -e "${JOURNAL_DISPLAY_FOLDER:-}/asks" ]; then
        : > "$1/question-open"
        rm -f "$1/question-ended"
        return 1
    fi
    [ -e "$1/question-open" ] || return 1
    rm -f "$1/question-open"
    : > "$1/question-ended"
}

# Renews the terminal chat's connection and says how this terminal takes newer files; the headers of the answer stay in
# the chat folder: sign_connection <origin> <chat folder> <digest of its own files>
sign_connection() {
    local updates=ask failure answered
    ! updates_by_itself "$1" || updates=always
    failure=$(print_update_failure "$1")
    : > "$2/sign.headers"
    {
        printf 'header = "Journal-Updates: %s"\n' "$updates"
        [ -z "$failure" ] || printf 'header = "Journal-Update-Failure: %s"\n' "$failure"
        ! asks_updates || printf 'header = "Journal-Shows-Updates: yes"\n'
        ! tells_update_question || printf 'header = "Journal-Tells-Update-Question: yes"\n'
        ! answered=$(read_update_answer once) || printf 'header = "Journal-Update-Once: %s"\n' "$answered"
        ! answered=$(read_update_answer refused) || printf 'header = "Journal-Update-Refused: %s"\n' "$answered"
        [ ! -e "$2/question-ended" ] || printf 'header = "Journal-Question-Ended: yes"\n'
        [ -z "$3" ] || printf 'header = "Journal-Client-Digest: %s"\n' "$3"
        ! waits_on_menu || printf 'header = "Journal-Menu-Waits: %s"\n' "$(cat "$JOURNAL_DISPLAY_FOLDER/menu-waits")"
    } | send_signed_lines "${JOURNAL_TOKEN:-}" --max-time 30 --connect-timeout 10 --request POST \
        --dump-header "$2/sign.headers" --output /dev/null "$1/terminal/sessions/sign" && rm -f "$2/question-ended"
}

# The way the journal's answer names; the driver's own way when it names none or one the driver cannot take yet.
read_wake_way() {
    local way
    find_header "$1" '[Jj]ournal-[Ww]ake-[Ww]ay:'
    way=$HEADER
    # Without a window every line is taken as a turn of its own by the script that runs the driver.
    [ "${JOURNAL_HEADLESS:-}" != yes ] || [ "$way" = interrupt ] || way=typing
    case "$way" in
        typing) is_behind_display && printf 'typing\n' || printf 'own\n' ;;
        channel) is_channel_open "$2" && printf 'channel\n' || printf 'own\n' ;;
        interrupt) is_behind_display && printf 'interrupt\n' || printf 'none\n' ;;
        settings) types_settings && printf 'settings\n' || printf 'none\n' ;;
        *) printf 'own\n' ;;
    esac
}

# Typing needs the display that owns the driver's terminal.
is_behind_display() {
    [ -d "${JOURNAL_DISPLAY_FOLDER:-}" ]
}

# The display around a driver of this client types the settings chosen in the journal; without a window nothing can.
types_settings() {
    is_behind_display && [ "${JOURNAL_DISPLAY_TYPES_SETTINGS:-}" = yes ] && [ "${JOURNAL_HEADLESS:-}" != yes ]
}

# A line the display has yet to type leaves no room for the next.
has_line_to_type() {
    is_behind_display || return 1
    [ -s "$JOURNAL_DISPLAY_FOLDER/wake-line" ] || [ -s "$JOURNAL_DISPLAY_FOLDER/settings-line" ]
}

wake_driver() {
    mark_news "$1"
    case "$1" in
        typing) leave_line_for_display "$3" ;;
        channel) wake_by_channel "$2" "$3" ;;
        interrupt) leave_interrupt_for_display ;;
        settings) leave_line_for_display "$3" settings-line ;;
        none) ;;
        *) start_turn_from_hook "$2" "$3" || type_behind_display "$3" ;;
    esac
}

# Has the display look at the screen when the driver starts no turn with its news: mark_news <way>
mark_news() {
    case "$1" in interrupt | settings | none) return 0 ;; esac
    is_behind_display && [ "${JOURNAL_HEADLESS:-}" != yes ] || return 0
    rm -f -- "$JOURNAL_DISPLAY_FOLDER/prompted"
    : > "$JOURNAL_DISPLAY_FOLDER/woken"
}

# A driver its own way cannot reach yet, such as Codex before its first turn, gets the line typed.
type_behind_display() {
    is_behind_display && leave_line_for_display "$1"
}

# The display types the line once nobody types; it is written whole before the display can see it:
# leave_line_for_display <file with the line> [name of the display's file]
leave_line_for_display() {
    local target
    target="$JOURNAL_DISPLAY_FOLDER/${2:-wake-line}"
    cp "$1" "$target.next"
    mv "$target.next" "$target"
    poke_headless
}

# The display presses Escape in the driver, which stops its turn as a user's Escape would; the mark stays until the next
# line is typed.
leave_interrupt_for_display() {
    : > "$JOURNAL_DISPLAY_FOLDER/interrupted"
    : > "$JOURNAL_DISPLAY_FOLDER/interrupt"
    wake_headless
}

longer_delay() {
    local next
    next=$(( $1 * 2 ))
    [ "$next" -gt 30 ] && next=30
    printf '%s\n' "$next"
}

main "$@"
