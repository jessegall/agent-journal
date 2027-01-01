#!/bin/sh
# Relays one hook of the agent's driver to the journal and plays back its reply: what to print and the exit code.
#   journal-hook <hook protocol> <moment>   (the hook's JSON on standard input, JOURNAL_TOKEN in the environment)
set -eu

# What the end of the script reads, however it got there: the moment, the hook's folder and tool, and whether the script
# ended it itself, with an answer or with its reason.
HOOK_TYPE=${2:-}
HOOK_SCRATCH=''
HOOK_FACTS=''
HOOK_TOOL=''
HOOK_ENDED=no
IN_PANIC=no

# A driver such as Codex runs the tool of a hook that ends with anything but 2, so a hook that falls over before a tool
# ends with 2. A tool that is always free, or one in a panic, ends with 1, which holds no tool.
end_hook() {
    local code=$1
    if [ "$HOOK_ENDED" = no ] && [ "$HOOK_TYPE" = PreToolUse ]; then
        code=2
        ! is_free_after_crash || code=1
        printf 'journal-hook: the hook script stopped on an error of its own.\n' >&2
    fi
    [ -z "$HOOK_SCRATCH" ] || rm -rf -- "$HOOK_SCRATCH" || :
    exit "$code"
}

# The hook may have stopped before its facts were read, so the tool's name is then looked up in what came of them.
is_free_after_crash() {
    local name
    [ "$IN_PANIC" != yes ] || return 0
    [ -z "$HOOK_TOOL" ] || { is_always_free "$HOOK_TOOL" && return 0 || return 1; }
    case "$HOOK_FACTS" in *'"tool_name":"mcp__journal__'*) ;; *) return 1 ;; esac
    name=${HOOK_FACTS#*'"tool_name":"'}
    is_always_free "${name%%'"'*}"
}

# Whether the tool is one of the journal's own that goes on also without an answer: the overview, what only reads or
# searches, writing a message and waiting for a process.
is_always_free() {
    case "$1" in mcp__journal__*) ;; *) return 1 ;; esac
    case "${1#mcp__journal__}" in
        overview_read | task_overview | plan_overview | search) ;;
        messages_create | message_reactions_add | processes_await) ;;
        agents_index | artifacts_index | artifacts_read | automation_drafts_index | automations_index) ;;
        automations_read | book_pages_read | books_index | books_read | comments_index | documents_index) ;;
        design_systems_index) ;;
        documents_read | folder_read | help_read | instructions_index | integration_actions_index) ;;
        integration_actions_read | integration_changes_read | integration_definitions_read) ;;
        integration_proposals_read | integrations_index | integrations_read | journal_invites_index) ;;
        machines_index | memories_index | messages_index | messages_read | metrics_read) ;;
        notes_index | notes_read) ;;
        plans_index | plugin_checks_read | plugin_files_index | plugin_files_read | plugin_releases_read) ;;
        plugin_sources_index | plugins_index | processes_index | processes_read | profiles_index) ;;
        projects_index | questions_index | script_language_read | scripts_read | skills_index | skills_read) ;;
        stops_read | system_log_index | system_log_read | tags_index | tags_read | tasks_index) ;;
        tool_descriptions_read | toolkit_images_index | toolkits_index | uploads_read) ;;
        *) return 1 ;;
    esac
}

trap 'end_hook "$?"' EXIT

# Shows the display around the driver that it runs, and that a turn began, so its screen is watched no longer: a driver
# can run its first hook and then wait on a screen of its own.
[ ! -d "${JOURNAL_DISPLAY_FOLDER:-}" ] || : > "$JOURNAL_DISPLAY_FOLDER/started"
[ ! -d "${JOURNAL_DISPLAY_FOLDER:-}" ] || [ "${2:-}" != UserPromptSubmit ] || : > "$JOURNAL_DISPLAY_FOLDER/prompted"

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"
. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/hook-transcript.sh"
. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/hook-branch.sh"
. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/hook-answer.sh"

# A panic is what the agent of the journal's own checkout starts with journal panic "<why>" when the journal locks it
# out: for this many of its tool uses nothing the journal answers holds it.
PANIC_TOOL_USES=10

# The most seconds a tool waits for the journal in a panic, as only its answer says that the user pressed Stop. Every
# other hook waits for nothing then.
PANIC_SECONDS=2

# How many seconds a hook waits for a journal that is starting, such as after an update.
START_SECONDS=${JOURNAL_START_SECONDS:-40}

# How many seconds one of the journal's own tools waits, as a driver that calls a journal that is gone drops its tools.
TOOL_START_SECONDS=${JOURNAL_START_SECONDS:-300}

# The most seconds a hook asks the journal, however often it tries. A driver gives a hook 600, and lets the tool run when
# the hook did not end by then: also a tool the journal would have refused.
HOOK_SECONDS=${JOURNAL_HOOK_SECONDS:-540}

# The files in which a project declares its commands, and the most bytes read of each.
MANIFESTS='composer.json package.json Makefile justfile pyproject.toml Cargo.toml'
MANIFEST_BYTES=65536

main() {
    local protocol hook_type failure=1 blocking limit=$HOOK_SECONDS
    HOOK_MOMENT='' HOOK_AGENT='' HOOK_SESSION='' HOOK_TRANSCRIPT='' HOOK_FOLDER='' HOOK_CALL=''
    HOOK_READ='' HOOK_UNLINED='' HOOK_PANIC='' HOOK_OPENS_SETTINGS=false HOOK_KEY='' PAYLOAD='' BRANCH=''
    REPLY='' REPLY_CODE='' REPLY_FOLLOWS='' REPLY_PRINTS='' REPLY_WARNS='' REPLY_HELD=''
    protocol=$1
    hook_type=$2
    # Drivers run a tool unless its hook ends 2; elsewhere 2 would block a stop, so other moments fail with 1. A tool waits
    # on its hook, so its first try is given a minute; any other may take most of the time a hook has.
    [ "$hook_type" != PreToolUse ] || { failure=2 && limit=60; }
    [ "$limit" -lt "$HOOK_SECONDS" ] || limit=$((HOOK_SECONDS * 8 / 9 + 1))
    blocking=$failure
    if is_nested "$hook_type" || is_unused "$hook_type"; then
        cat > /dev/null
        exit 0
    fi
    # A launcher that may run the turn again keeps the end of the session and sends it itself, as it ends the run.
    if [ "$hook_type" = SessionEnd ] && [ -n "${JOURNAL_SESSION_END_FILE:-}" ]; then
        cat > "$JOURNAL_SESSION_END_FILE"
        exit 0
    fi
    case "$hook_type" in
        PreCompact | PostCompact)
            send_compaction "$protocol" "$hook_type"
            exit 0
            ;;
    esac
    command -v jq > /dev/null 2>&1 || fail "jq is missing, so the hook cannot be relayed" "$failure"
    load_driver_facts
    read_hook "$hook_type" || exit 1
    # A driver that is stopped while it starts the hook gives nothing, so there is no hook to send.
    if [ -z "$PAYLOAD" ]; then
        [ "$hook_type" != PreToolUse ] || fail "the driver gave no hook" "$failure"
        exit 0
    fi
    forget_question
    [ "$hook_type" != PreToolUse ] || await_longer_for_journal_tools
    if follow_panic "$hook_type"; then
        IN_PANIC=yes
        START_SECONDS=0
        failure=0
        limit=$PANIC_SECONDS
    fi
    if [ "$IN_PANIC" = yes ] && [ "$hook_type" != PreToolUse ]; then
        trap - EXIT
        relay_afterwards "$protocol" "$hook_type" < /dev/null > /dev/null 2>&1 &
        exit 0
    fi
    answer_hook "$protocol" "$hook_type" "$limit" "$failure" "$blocking"
}

# Gives a tool of the journal the longer wait, as Claude Code drops all of them after a few calls that fail to connect.
await_longer_for_journal_tools() {
    case "$HOOK_TOOL" in mcp__journal__*) START_SECONDS=$TOOL_START_SECONDS ;; esac
}

# Sends the hook of a compaction as it came, and does not wait for the journal: send_compaction <protocol> <type>
# Nothing is printed, as a driver puts what this hook prints into its instructions for the summary. The hook is read
# here: what a driver gives can be a socket, which Linux never lets a program open again by its name.
send_compaction() {
    local origin payload=
    origin=$(read_origin) || return 0
    IFS= read -r payload || [ -n "$payload" ] || return 0
    send_signed "${JOURNAL_TOKEN:-}" --max-time 30 --connect-timeout 10 --header 'Content-Type: application/json' \
        --header "Journal-Hook-Event: $2" --data-binary @/dev/fd/3 --output /dev/null "$origin/hooks/$1" \
        < /dev/null > /dev/null 2>&1 3<<EOF &
$payload
EOF
}

# Sends a hook that nobody waits for, in half a minute at most: relay_afterwards <protocol> <type>
relay_afterwards() {
    trap '[ -z "$HOOK_SCRATCH" ] || rm -rf -- "$HOOK_SCRATCH"' EXIT
    answer_hook "$1" "$2" 30 0 0
}

# Has the journal answer the hook, and gives its answer to the driver:
#   answer_hook <protocol> <type> <the most seconds of one try> <the code of a failure> <the code that blocks>
answer_hook() {
    local protocol=$1 hook_type=$2 limit=$3 failure=$4 blocking=$5 origin
    if [ "$hook_type" = MessageDisplay ]; then
        relay_shown_text
        exit 0
    fi
    if [ "$hook_type" = UserPromptSubmit ] && [ "$HOOK_OPENS_SETTINGS" = true ]; then
        open_settings "$protocol"
        exit 0
    fi
    origin=$(read_origin) || fail "the journal's address is not set" "$failure"
    if [ "$hook_type" = PreToolUse ] && [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
        . "$JOURNAL_BUNDLE/lib/machine-process.sh"
        await_machine_report "$JOURNAL_SERVER_FOLDER" "$JOURNAL_MACHINE_RUN" "$HOOK_SECONDS" ||
            fail "the machine is waiting for the journal" "$failure"
    fi
    keep_plain_hook
    add_driver_facts
    # When a tool may have switched it, and at the start of a turn.
    case "$HOOK_MOMENT" in
        PostToolUse | UserPromptSubmit)
            find_branch
            add_branch
            ;;
    esac
    add_lag
    add_manifests
    keep_session
    ! goes_on_unanswered "$hook_type" || failure=0
    relay_with_facts "$origin" "$protocol" "$limit" || explain_curl_exit "$?" "$failure"
    # A closed session stays closed, also in a panic and for the journal's own tools.
    [ "$STATUS" != 401 ] || failure=$blocking
    verify_status "$STATUS" "$failure"
    settle_facts || :
    read_reply || fail "the journal's reply was unreadable" "$failure"
    keep_held_mark "$hook_type"
    [ "$REPLY_CODE" != 0 ] || follow_files "$hook_type" "$protocol"
    play_reply
}

explain_curl_exit() {
    case "$1" in
        28) fail "the journal did not answer in time" "$2" ;;
        *) fail "the journal could not be reached (curl exit $1)" "$2" ;;
    esac
}

# Fails for any other status than 200, with the words of the journal when it refused something:
#   verify_status <status> <the code of a failure>
verify_status() {
    local words=''
    [ "$1" != 403 ] || words=${REPLY%%"$NEWLINE"*}
    case "$1:$words" in
        200:) ;;
        401:) fail "this session was closed, taken over, or its folder removed" "$2" ;;
        403:?*) fail "the journal refused the hook: ${words%.}" "$2" ;;
        *) fail "the journal refused the hook with status $1" "$2" ;;
    esac
}

# Notes what the journal has. Facts it refused wait for the next look, which finds them again. Refused a second time
# they are left out, or they would come back with every hook: the next look then goes on behind them.
settle_facts() {
    local look waiting
    look="$LOOK_FOLDER/look-${OWN_TRANSCRIPT##*/}.json"
    waiting="$LOOK_FOLDER/waiting-${OWN_TRANSCRIPT##*/}.json"
    if [ "$FACTS_WAIT" = no ]; then
        keep_driver_facts
        [ "$LOOKED" = yes ] || return 0
        [ "$LOOK_HOLDS" = yes ] || keep_look "$look"
        [ ! -f "$waiting" ] || rm -f -- "$waiting"
    elif [ "$LOOKED" = yes ] && [ -f "$waiting" ]; then
        mv -f "$waiting" "$look"
        printf '%s %s: the journal refused these facts twice, so they are left out: %s\n' "$HOOK_KEY" "$HOOK_MOMENT" \
            "$LOOK_NEWS" >> "$LOOK_FOLDER/left-out-facts.log"
        printf 'journal-hook: the journal refused some facts twice; see %s.\n' "$LOOK_FOLDER/left-out-facts.log" >&2
    elif [ "$LOOKED" = yes ]; then
        keep_look "$waiting"
    fi
}

# Has the display type again: the question the driver showed is over once the tool that asked it ran, or a turn began or
# ended.
forget_question() {
    local asks="${JOURNAL_DISPLAY_FOLDER:-}/asks" asked=''
    [ -e "$asks" ] || return 0
    case "$HOOK_MOMENT" in
        PostToolUse*)
            read -r asked < "$asks" || :
            [ "$asked" = "$HOOK_TOOL" ] || return 0
            ;;
        SessionStart | Stop | UserPromptSubmit) ;;
        *) return 0 ;;
    esac
    rm -f "$asks"
}

# Whether the hook is of a program the agent started in its own shell, such as claude -p: only what that shell runs has
# JOURNAL_SEGMENT. Its start and end would count as those of the agent, and close the agent's session. Its tools do
# follow the rules of the agent.
is_nested() {
    [ -n "${JOURNAL_SEGMENT:-}" ] || return 1
    case "$1" in PreToolUse | PostToolUse*) return 1 ;; esac
}

# Whether the journal does nothing with the hook. A driver that reads its hooks only at its start names these all the same,
# so that a later version of this script can use them in a terminal that runs.
is_unused() {
    case "$1" in PermissionRequest | Interrupt) return 0 ;; esac
    return 1
}

# Starts the panic the agent asks for, or counts the tool use of the one that runs. Each use is a line of its own, so
# tools used at the same moment are all counted. It fails when no panic runs.
follow_panic() {
    local panic
    is_journal_checkout && [ -z "$HOOK_AGENT" ] || return 1
    case "$HOOK_SESSION" in '' | *[!A-Za-z0-9_-]*) return 1 ;; esac
    panic="${JOURNAL_ORIGIN_FILE%/*}/panics/$HOOK_SESSION"
    # An agent last refused as held starts none, so a slow journal opens nothing.
    if [ "$1" = PreToolUse ] && [ -n "$HOOK_PANIC" ] && [ ! -s "${JOURNAL_ORIGIN_FILE%/*}/held-$HOOK_SESSION" ]; then
        mkdir -p "${panic%/*}" && : > "$panic" || return 1
        add_fact '{journal_panic: $reason}' --arg reason "$HOOK_PANIC" || :
        return 0
    fi
    [ -f "$panic" ] || return 1
    [ "$1" != PreToolUse ] || printf 'used\n' >> "$panic"
    [ "$(wc -l < "$panic")" -gt "$PANIC_TOOL_USES" ] || return 0
    rm -f -- "$panic"
    return 1
}

# Marks the session while the last answer before a tool refused the agent as held: keep_held_mark <type>
keep_held_mark() {
    local mark
    [ "$1" = PreToolUse ] && is_journal_checkout && [ -z "$HOOK_AGENT" ] || return 0
    case "$HOOK_SESSION" in '' | *[!A-Za-z0-9_-]*) return 0 ;; esac
    mark="${JOURNAL_ORIGIN_FILE%/*}/held-$HOOK_SESSION"
    if [ "$REPLY_HELD" = true ]; then
        printf 'held\n' > "$mark" || :
    elif [ -s "$mark" ]; then
        printf '' > "$mark" || :
    fi
}

# Ends the panic that runs.
end_panic() {
    rm -f -- "${JOURNAL_ORIGIN_FILE%/*}/panics/$HOOK_SESSION"
}

# Whether the agent works on the journal itself, the only place a panic exists.
is_journal_checkout() {
    [ -n "${JOURNAL_ORIGIN_FILE:-}" ] && [ -f "${JOURNAL_PROJECT_ROOT:-}/app/Drivers/resources/journal-hook.sh" ]
}

# Passes on the next lines of what the agent writes. The driver holds them back until this ends, so it takes three
# seconds at most, and lines the journal did not get only fail to show there. What a native agent writes is left out.
relay_shown_text() {
    local origin
    [ -z "$HOOK_AGENT" ] || return 0
    origin=$(read_origin) || return 0
    send_shown_text "$origin" "$PAYLOAD" || :
}

# Sends a piece of text to the journal, failing when it does not arrive: send_shown_text <origin> <text as JSON>
send_shown_text() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 3 --connect-timeout 1 --header 'Content-Type: application/json' \
        --data-binary @/dev/fd/3 --fail --output /dev/null "$1/run-texts" 3<<EOF
$2
EOF
}

# Blocks the prompt, and shows the settings through the terminal display or the journal's tmux; elsewhere it says how
# to open them.
open_settings() {
    local reason bundle JOURNAL_TEXTS
    bundle=${JOURNAL_BUNDLE:-/usr/local/share/journal}
    . "$bundle/lib/texts.sh"
    JOURNAL_TEXTS=$bundle/texts.tsv
    if reason=$(request_display_settings); then
        :
    elif [ -n "${JOURNAL_SWITCH_SOCKET:-}" ] && tmux -S "$JOURNAL_SWITCH_SOCKET" select-window -t settings 2> /dev/null; then
        reason=$(print_text hook.settings_open key "${JOURNAL_SWITCH_KEY:-F12}")
    elif [ -z "${JOURNAL_SWITCH_KEY:-}" ]; then
        reason=$(print_text hook.settings_start driver "$1")
    elif [ "$JOURNAL_SWITCH_KEY" = off ]; then
        reason=$(print_text hook.settings_other_terminal)
    else
        reason=$(print_text hook.settings_key key "$JOURNAL_SWITCH_KEY")
    fi
    HOME=/dev/null jq -n --arg reason "$reason" '{decision: "block", reason: $reason}'
}

# Leaves the request the terminal display's key loop reads and prints the line that says so; it fails where no display
# runs.
request_display_settings() {
    local bundle JOURNAL_TEXTS
    [ -n "${JOURNAL_DISPLAY_FOLDER:-}" ] && [ -d "$JOURNAL_DISPLAY_FOLDER" ] || return 1
    bundle=${JOURNAL_BUNDLE:-$(dirname "$0")}
    [ -f "$bundle/lib/texts.sh" ] || return 1
    . "$bundle/lib/texts.sh"
    JOURNAL_TEXTS=$bundle/texts.tsv
    : > "$JOURNAL_DISPLAY_FOLDER/open-settings"
    print_text hook.settings_opening
}

# Send manifests from the working folder or Git root at session start. Leave out oversized files.
add_manifests() {
    local folder=$HOOK_FOLDER top name found texts=''
    [ "$HOOK_MOMENT" = SessionStart ] && [ -z "$HOOK_AGENT" ] || return 0
    [ -n "$folder" ] && [ -d "$folder" ] || return 0
    top=$(git -c safe.directory='*' -C "$folder" rev-parse --show-toplevel 2> /dev/null) || top=$folder
    set --
    for name in $MANIFESTS; do
        found=$folder/$name
        [ -f "$found" ] || found=$top/$name
        [ -f "$found" ] && [ -r "$found" ] && [ "$(wc -c < "$found")" -le "$MANIFEST_BYTES" ] || continue
        texts="$texts, \"$name\": \$text$#"
        set -- "$@" --rawfile "text$#" "$found"
    done
    [ "$#" -gt 0 ] || return 0
    add_fact "{journal_manifests: {${texts#, }}}" "$@" || :
}

# A driver that is woken by queueing a line for its conversation, such as Codex, keeps its conversation's id in a file.
keep_session() {
    [ -n "${JOURNAL_SESSION_FILE:-}" ] && [ -n "$HOOK_SESSION" ] || return 0
    printf '%s\n' "$HOOK_SESSION" > "$JOURNAL_SESSION_FILE"
}

# Keeps the edits the driver may not report. A separate script reports what differs once the line ends:
#   follow_files <moment> <protocol>
follow_files() {
    case "$1" in
        PreToolUse) [ -z "$REPLY_FOLLOWS" ] || keep_files "$2" || : ;;
        PostToolUse*)
            keep_unlined || :
            report_files
            ;;
        UserPromptSubmit | Stop | SubagentStop) forget_files ;;
    esac
}

# Keeps the named files up to one byte more than can be shown, with one program for all of them: head writes the name
# above each when there are more. Claude already reports files in its starting repository: keep_files <protocol>
keep_files() {
    local kept path names='' number=0 place=0
    set -- "$1"
    while IFS= read -r path; do
        if [ "$1" = claude ]; then
            crosses_repository "$HOOK_FOLDER" "${path%/*}" || continue
        fi

        names=$names$path$NEWLINE
        number=$((number + 1))
        [ -f "$path" ] && [ ! -L "$path" ] || continue
        place=$number
        set -- "$@" "$path"
    done <<EOF
$REPLY_FOLLOWS
EOF
    [ -n "$names" ] || return 0
    kept=$(name_kept) && make_kept_folder || return 1
    shift
    umask 077
    printf '%s' "$names" > "$kept.names"
    case "$#" in
        0) ;;
        1) head -c 1048577 < "$1" > "$kept.$place" 2> /dev/null || : ;;
        *) head -c 1048577 "$@" > "$kept.before" 2> /dev/null || : ;;
    esac
}

# The folder of all that is kept stays, so mostly it is there already.
make_kept_folder() {
    local folder
    folder=$(print_kept_folder)
    [ -d "$folder" ] || (umask 077 && mkdir -p "$folder")
}

# A new file had no text before, so naming it is enough for its lines to be reported.
keep_unlined() {
    local kept
    [ -n "$HOOK_UNLINED" ] || return 0
    kept=$(name_kept) && make_kept_folder || return 1
    (umask 077 && printf '%s\n' "$HOOK_UNLINED" >> "$kept.names")
}

# Whether a named destination is in a repository distinct from where the line started.
crosses_repository() {
    local folder repository='' start=''
    [ "${1%/}" != "${2%/}" ] || return 1
    for folder in "${1%/}" "${2%/}"; do
        start=$repository
        repository=''
        case "$folder" in /*) ;; *) continue ;; esac
        while [ -n "$folder" ]; do
            if [ -e "$folder/.git" ]; then
                repository=$folder
                break
            fi
            folder=${folder%/*}
        done
    done
    [ -n "$repository" ] && [ "$repository" != "$start" ]
}

# Behind the answer, what was kept goes in a folder of its own, which the script removes. Nothing there keeps the output
# of the hook open, as a driver throws an answer away whose output does not close. The mark says that the line ended, so
# it stays when the turn ends. An older client leaves a whole folder, which is taken as it is.
report_files() {
    local kept ended file script=/usr/local/bin/journal-file-report
    [ -d "$(print_kept_folder)" ] && kept=$(name_kept) || return 0
    [ -f "$kept.names" ] || [ -d "$kept" ] || return 0
    [ -z "${JOURNAL_SERVER_FOLDER:-}" ] || script=${JOURNAL_BUNDLE:-}/journal-file-report.sh
    [ -f "$script" ] || return 0
    ended=${kept%/*}/ended-${kept##*/}
    : > "$kept.ended"
    (
        trap '' HUP
        umask 077
        if [ -d "$kept" ]; then mv "$kept" "$ended"; else mkdir "$ended"; fi
        for file in "$kept".*; do
            [ "$file" = "$kept.ended" ] || mv "$file" "$ended/${file##*.}"
        done
        rm -f -- "$kept.ended"
        exec sh "$script" "$ended" "$HOOK_CALL" "$HOOK_FOLDER"
    ) > /dev/null 2>&1 < /dev/null &
}

# A tool the user refused or interrupted never ends, so what was kept for it goes with the turn of its agent.
forget_files() {
    local kept
    set --
    for kept in "$(print_kept_folder)/$HOOK_SESSION.${HOOK_AGENT:-main}".*; do
        if [ -d "$kept" ]; then
            [ -e "$kept.ended" ] || set -- "$@" "$kept"
        elif [ -f "$kept" ]; then
            [ -e "${kept%.*}.ended" ] || set -- "$@" "$kept"
        fi
    done
    [ "$#" -eq 0 ] || rm -rf -- "$@"
}

# The name of what is kept for the call. An agent the driver runs by itself has the session of the agent that started
# it, so its own id stands in the name too. It fails for a call without a name of its own.
name_kept() {
    case "$HOOK_CALL" in '' | *[!0-9A-Za-z_-]*) return 1 ;; esac
    case "$HOOK_SESSION$HOOK_AGENT" in *[!0-9A-Za-z_-]*) return 1 ;; esac
    printf '%s/%s.%s.%s\n' "$(print_kept_folder)" "$HOOK_SESSION" "${HOOK_AGENT:-main}" "$HOOK_CALL"
}

print_kept_folder() {
    if [ -n "${JOURNAL_SERVER_FOLDER:-}" ]; then
        printf '%s\n' "$JOURNAL_SERVER_FOLDER/kept-files"
    else
        printf '%s\n' "$HOME/.journal-kept-files"
    fi
}

# Whether nothing but an answer of the journal holds what the hook is about: one of the journal's own tools, and before
# it runs only one that is always free.
goes_on_unanswered() {
    case "$HOOK_TOOL" in mcp__journal__*) ;; *) return 1 ;; esac
    [ "$1" != PreToolUse ] || is_always_free "$HOOK_TOOL"
}

main "$@"
