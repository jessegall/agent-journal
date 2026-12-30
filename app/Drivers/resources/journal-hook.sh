#!/bin/sh
# Relays one hook of the agent's driver to the journal and plays back its reply: what to print and the exit code.
#   journal-hook <hook protocol> <moment>   (the hook's JSON on standard input, JOURNAL_TOKEN in the environment)
set -eu

# What the end of the script reads, however it got there: the moment, the hook's folder and tool, and whether the script
# ended it itself, with an answer or with its reason.
HOOK_TYPE=${2:-}
HOOK_SCRATCH=''
HOOK_TOOL=''
HOOK_ENDED=no
IN_PANIC=no

# A driver such as Codex runs the tool of a hook that ends with anything but 2, so a hook that falls over before a tool
# ends with 2. A tool that is always free, or one in a panic, ends with 1, which holds no tool.
end_hook() {
    local code=$1
    if [ "$HOOK_ENDED" = no ] && [ "$HOOK_TYPE" = PreToolUse ]; then
        code=2
        ! is_free_of_a_crash || code=1
        printf 'journal-hook: the hook script stopped on an error of its own.\n' >&2
    fi
    [ -z "$HOOK_SCRATCH" ] || rm -rf -- "$HOOK_SCRATCH" || :
    exit "$code"
}

# The hook may have stopped before its facts were read, so the tool's name is then looked up in what was received.
is_free_of_a_crash() {
    local line='' name
    [ "$IN_PANIC" != yes ] || return 0
    [ -z "$HOOK_TOOL" ] || { is_always_free "$HOOK_TOOL" && return 0 || return 1; }
    [ -f "$HOOK_SCRATCH/received" ] || return 1
    while IFS= read -r line || [ -n "$line" ]; do
        case "$line" in
            *'"tool_name":"mcp__journal__'*)
                name=${line#*'"tool_name":"'}
                is_always_free "${name%%'"'*}" && return 0 || return 1
                ;;
        esac
    done < "$HOOK_SCRATCH/received"
    return 1
}

# Whether the tool is one of the journal's own that goes on also without an answer: the overview, what only reads or
# searches, writing a message and waiting for a process.
is_always_free() {
    case "$1" in mcp__journal__*) ;; *) return 1 ;; esac
    case "${1#mcp__journal__}" in
        overview_read | task_overview | plan_overview | search) ;;
        messages_create | messages_create_many | processes_await) ;;
        agents_index | artifacts_index | artifacts_read | automation_drafts_index | automations_index) ;;
        automations_read | book_pages_read | books_index | books_read | comments_index | documents_index) ;;
        documents_read | folder_read | help_read | instructions_index | integration_actions_index) ;;
        integration_actions_read | integration_changes_read | integration_definitions_read) ;;
        integration_proposals_read | integrations_index | integrations_read | journal_invites_index) ;;
        machines_index | memories_index | messages_index | messages_read | notes_index | notes_read) ;;
        plans_index | plugin_checks_read | plugin_files_index | plugin_files_read | plugin_releases_read) ;;
        plugin_sources_index | plugins_index | processes_index | processes_read | profiles_index) ;;
        projects_index | questions_index | script_language_read | scripts_read | skills_index | skills_read) ;;
        system_log_index | system_log_read | tags_index | tags_read | tasks_index | toolkit_images_index) ;;
        toolkits_index | uploads_read) ;;
        *) return 1 ;;
    esac
}

trap 'end_hook "$?"' EXIT

# Tells the display around the driver that it runs, and that a turn began, so its screen is watched no longer: a driver
# can run its first hook and then wait on a screen of its own.
[ ! -d "${JOURNAL_DISPLAY_FOLDER:-}" ] || : > "$JOURNAL_DISPLAY_FOLDER/started"
[ ! -d "${JOURNAL_DISPLAY_FOLDER:-}" ] || [ "${2:-}" != UserPromptSubmit ] || : > "$JOURNAL_DISPLAY_FOLDER/prompted"

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"

# What a driver's context reader found, as the hook names it: a number of tokens, or the tokens with the context's
# window, the effort, the limits of the subscription, what the agent wrote, the driver's own prompts on a schedule and the messages
# it gave the agent.
CONTEXT_FACTS='if type == "object"
    then {
        journal_context_tokens: .tokens,
        journal_context_window: .window,
        journal_effort: .effort,
        journal_answering_model: .model,
        journal_subscription: .subscription,
        journal_usage_limits: .limits,
        journal_texts: .texts,
        journal_tool_failures: .toolFailures,
        journal_scheduled_prompts: .scheduled,
        journal_shown_messages: .shownMessages
    } | with_entries(select(.value))
    else {journal_context_tokens: .} end'

# What the scripts need of a hook, as shell assignments: read in one go, as each program started costs a tool time.
# HOOK_UNLINED holds the new files Claude lists of a shell line without their lines, 64 at most.
HOOK_FACTS='def text: if type == "string" then . else "" end;
    def unlined: ([.tool_response | objects | .bashEditDiff | objects] | first // {}) as $edit
        | [$edit.files[]? | select(.hunks? | length > 0) | .filePath] as $lined
        | [$edit.createdFiles[]? | strings | select(startswith("/") and (contains("\n") | not))] - $lined
        | .[:64] | join("\n");
    @sh "HOOK_UNLINED=\(unlined)",
    @sh "HOOK_MOMENT=\(.hook_event_name | text)",
    @sh "HOOK_AGENT=\(.agent_id | text)",
    @sh "HOOK_SESSION=\(.session_id | text)",
    @sh "HOOK_TRANSCRIPT=\(.transcript_path | text)",
    @sh "HOOK_FOLDER=\(.cwd | text)",
    @sh "HOOK_TOOL=\(.tool_name | text)",
    @sh "HOOK_CALL=\(.tool_use_id | text)",
    @sh "HOOK_NAMES_OUTPUT=\(.prompt | text | contains("<output-file>"))",
    @sh "HOOK_NAMES_PANIC=\(.tool_input.command? | text | contains("journal panic"))"'

# The journal's reply as shell assignments: one JSON object whose texts, when given, are strings and whose exit code is
# one a driver knows; nothing for any other.
REPLY_FACTS='if length == 1 then .[0] else empty end
    | select((.stdout // "" | type) == "string" and (.stderr // "" | type) == "string")
    | select(.exitCode == 0 or .exitCode == 1 or .exitCode == 2)
    | @sh "REPLY_CODE=\(.exitCode)",
      @sh "REPLY_FOLLOWS=\(.follows // [] | map(strings | select(startswith("/") and (contains("\n") | not))) | join("\n"))",
      @sh "REPLY_PRINTS=\((.stdout // "") != "")",
      @sh "REPLY_WARNS=\((.stderr // "") != "")"'

# A panic is what the agent of the journal's own checkout starts with journal panic "<why>" when the journal locks it
# out: for this many of its tool uses nothing the journal answers holds it.
PANIC_TOOL_USES=10

# The most seconds a tool waits for the journal in a panic, as only its answer says that the user pressed Stop. Every
# other hook waits for nothing then.
PANIC_SECONDS=2

# How many seconds a hook waits for a journal that is starting, such as after an update.
START_SECONDS=${JOURNAL_START_SECONDS:-40}

# The most seconds a hook asks the journal, however often it tries. A driver gives a hook 600, and lets the tool run when
# the hook did not end by then: also a tool the journal would have refused.
HOOK_SECONDS=${JOURNAL_HOOK_SECONDS:-540}

# The files in which a project declares its commands, and the most bytes read of each.
MANIFESTS='composer.json package.json Makefile justfile pyproject.toml Cargo.toml'
MANIFEST_BYTES=65536

# The most files that changed on both sides a hook names.
LAG_FILES=20

main() {
    local protocol hook_type failure=1 blocking limit=$HOOK_SECONDS folder
    HOOK_MOMENT='' HOOK_AGENT='' HOOK_SESSION='' HOOK_TRANSCRIPT='' HOOK_FOLDER='' HOOK_TOOL='' HOOK_CALL=''
    HOOK_NAMES_OUTPUT=false HOOK_NAMES_PANIC=false HOOK_UNLINED=''
    REPLY_CODE='' REPLY_FOLLOWS='' REPLY_PRINTS=false REPLY_WARNS=false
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
    command -v jq > /dev/null 2>&1 || fail "jq is missing, so the hook cannot be relayed" "$failure"
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    HOOK_SCRATCH=$folder
    read_facts "$folder/received" || fail "the hook could not be read" "$failure"
    forget_question
    if follow_panic "$hook_type" "$folder/received"; then
        IN_PANIC=yes
        START_SECONDS=0
        failure=0
        limit=$PANIC_SECONDS
    fi
    if [ "$IN_PANIC" = yes ] && [ "$hook_type" != PreToolUse ]; then
        SENT_FOLDER=$folder
        trap - EXIT
        relay_afterwards "$protocol" "$hook_type" "$folder" < /dev/null > /dev/null 2>&1 &
        exit 0
    fi
    answer_hook "$protocol" "$hook_type" "$folder" "$limit" "$failure" "$blocking"
}

# Sends a hook that nobody waits for, in half a minute at most, and removes its folder:
#   relay_afterwards <protocol> <type> <folder>
relay_afterwards() {
    trap 'rm -rf -- "$SENT_FOLDER"' EXIT
    answer_hook "$1" "$2" "$3" 30 0 0
}

# Has the journal answer the hook, and gives its answer to the driver:
#   answer_hook <protocol> <type> <folder> <the most seconds of one try> <the code of a failure> <the code that blocks>
answer_hook() {
    local protocol=$1 hook_type=$2 folder=$3 limit=$4 failure=$5 blocking=$6 origin status
    local TRANSCRIPT_END=''
    if [ "$hook_type" = MessageDisplay ]; then
        relay_shown_text "$folder"
        exit 0
    fi
    if is_settings_command "$hook_type" "$folder/received"; then
        open_settings "$protocol"
        exit 0
    fi
    origin=$(read_origin) || fail "the journal's address is not set" "$failure"
    if [ "$hook_type" = PreToolUse ] && [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
        . "$JOURNAL_BUNDLE/lib/machine-process.sh"
        await_machine_report "$JOURNAL_SERVER_FOLDER" "$JOURNAL_MACHINE_RUN" "$HOOK_SECONDS" ||
            fail "the machine is waiting for the journal" "$failure"
    fi
    load_driver_facts
    if TRANSCRIPT_END=$(read_transcript "$HOOK_TRANSCRIPT"); then
        save_transcript "$folder/received.transcript"
    fi
    add_driver_facts "$folder/received"
    add_lag "$folder/received"
    add_manifests "$folder/received"
    merge_facts "$folder/received" "$folder/payload"
    keep_session
    ! goes_on_unanswered "$hook_type" || failure=0
    relay_until_answered "$origin" "$protocol" "$folder" "$limit" || explain_curl_exit "$?" "$failure"
    read -r status < "$folder/status" || [ -n "$status" ] || status=000
    # A closed session stays closed, also in a panic and for the journal's own tools.
    [ "$status" != 401 ] || failure=$blocking
    verify_status "$status" "$failure" "$folder/reply"
    keep_driver_facts "$folder/received"
    read_reply "$folder/reply" || fail "the journal's reply was unreadable" "$failure"
    [ "$REPLY_CODE" != 0 ] || follow_files "$hook_type" "$protocol"
    play_reply "$folder/reply"
}

# Has the display type again: the question the driver showed is over once the tool that asked it ran, or a turn began or
# ended.
forget_question() {
    local asks="${JOURNAL_DISPLAY_FOLDER:-}/asks"
    [ -e "$asks" ] || return 0
    case "$HOOK_MOMENT" in
        PostToolUse*) [ "$(cat "$asks")" = "$HOOK_TOOL" ] || return 0 ;;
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
    case "$1" in PermissionRequest | PreCompact | PostCompact | Interrupt) return 0 ;; esac
    return 1
}

# Keeps the input and writes its shell-quoted facts in the same read. A malformed body goes on without facts. jq 1.6 puts
# quotes around what `stderr` writes, and none around what halt_error does.
read_facts() {
    jq -jRs "., ((try fromjson catch null) | objects | [$HOOK_FACTS] | join(\"\n\") | halt_error(0))" \
        > "$1" 2> "$1.facts" || return 1
    . "$1.facts"
}

# Puts all that was found about the hook in one payload: the files named with-<what>, what the driver's own reader finds in
# the end of the transcript, the branch and what the driver reports elsewhere. A context is full at the size the driver was
# started with, or at the window that reader found when that is smaller: merge_facts <what was received> <payload>
merge_facts() {
    local received=$1 payload=$2 branch='' reader transcript=/dev/null reported line find_usage=''
    reader=${JOURNAL_CONTEXT_USAGE_READER:-/etc/journal/context-usage.jq}
    if [ -s "$received.transcript" ] && [ -f "$reader" ]; then
        transcript=$received.transcript
        # A driver that looks in another one for the rest keeps that of the session here.
        [ ! -f "$received.session" ] || transcript=$received.session
        while IFS= read -r line || [ -n "$line" ]; do
            find_usage="$find_usage$line
"
        done < "$reader"
    fi
    # A driver that reports its model, its effort, its context and its limits elsewhere, such as Claude in its status line,
    # leaves them in a file per session.
    reported=${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}/$HOOK_SESSION.json
    [ -n "$HOOK_SESSION" ] && [ -f "$reported" ] || reported=/dev/null
    # When a tool may have switched it, and at the start of a turn.
    case "$HOOK_MOMENT" in PostToolUse | UserPromptSubmit) branch=$(print_branch) ;; esac
    set -- "$received".with-*
    [ -f "$1" ] || shift
    jq -s --arg window "${JOURNAL_CONTEXT_WINDOW:-}" --arg branch "$branch" --rawfile reported "$reported" \
        --rawfile transcript "$transcript" "
        ([try (\$transcript | split(\"\\n\")[-101:] | map(fromjson? // empty) | (${find_usage:-empty}
            ) | $CONTEXT_FACTS) catch empty] | first // {}) as \$usage | "'
        (reduce .[] as $facts ({}; . + $facts)) + $usage
        + ($reported | fromjson? // {} | {
              journal_context_percent: .percent,
              journal_context_window: .window,
              journal_model: .model,
              journal_effort: .effort,
              journal_compact_window: .compact,
              journal_usage_limits: .limits
          } | with_entries(select(.value != null)))
        + (if $branch == "" then {} else {journal_branch: $branch} end)
        | ([.journal_context_window, ($window | tonumber? // null)] | map(select(. != null)) | min) as $full
        | if $full == null then . else .journal_context_window = $full end' "$received" "$@" > "$payload" 2> /dev/null ||
        cp "$received" "$payload"
}

# Starts the panic the agent asks for, or counts the tool use of the one that runs. Each use is a line of its own, so
# tools used at the same moment are all counted. It fails when no panic runs.
follow_panic() {
    local panic reason
    is_journal_checkout && [ -z "$HOOK_AGENT" ] || return 1
    case "$HOOK_SESSION" in '' | *[!A-Za-z0-9_-]*) return 1 ;; esac
    panic="${JOURNAL_ORIGIN_FILE%/*}/panics/$HOOK_SESSION"
    if [ "$1" = PreToolUse ] && [ "$HOOK_NAMES_PANIC" = true ] && reason=$(read_panic_reason "$2"); then
        mkdir -p "$(dirname "$panic")" && : > "$panic" || return 1
        jq --arg reason "$reason" '. + {journal_panic: $reason}' "$2" > "$2.panic" && mv "$2.panic" "$2"
        return 0
    fi
    [ -f "$panic" ] || return 1
    [ "$1" != PreToolUse ] || printf 'used\n' >> "$panic"
    [ "$(wc -l < "$panic")" -gt "$PANIC_TOOL_USES" ] || return 0
    rm -f -- "$panic"
    return 1
}

# Whether the agent works on the journal itself, the only place a panic exists.
is_journal_checkout() {
    [ -n "${JOURNAL_ORIGIN_FILE:-}" ] && [ -f "${JOURNAL_PROJECT_ROOT:-}/app/Drivers/resources/journal-hook.sh" ]
}

# The reason of a shell line that is journal panic "<why>" and nothing else; a longer line starts none.
read_panic_reason() {
    jq -er '.tool_input.command? | strings
        | capture("^\\s*journal panic\\s+(\"(?<double>[^\"`$\\\\\n]+)\"|\u0027(?<single>[^\u0027\n]+)\u0027)\\s*$")
        | .double // .single' "$1" 2> /dev/null
}

# Passes on the next lines of what the agent writes. The driver holds them back until this ends, so it takes three
# seconds at most, and lines the journal did not get only fail to show there. What a native agent writes is left out.
relay_shown_text() {
    local origin
    [ -z "$HOOK_AGENT" ] || return 0
    origin=$(read_origin) || return 0
    jq '{textId: .message_id, index: .index, words: .delta}' "$1/received" > "$1/shown" 2> /dev/null || return 0
    send_shown_text "$origin" "$1/shown" || :
}

# Sends a piece of text to the journal, failing when it does not arrive: send_shown_text <origin> <file>
send_shown_text() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 3 --connect-timeout 1 --header 'Content-Type: application/json' \
        --data-binary "@$2" --fail --output /dev/null "$1/run-texts"
}

# Whether the user typed /journal, which opens the settings and never reaches the model.
is_settings_command() {
    [ "$1" = UserPromptSubmit ] || return 1
    jq -e '(.prompt // "") | gsub("^\\s+|\\s+$"; "") == "/journal"' "$2" > /dev/null 2>&1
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
    jq -n --arg reason "$reason" '{decision: "block", reason: $reason}'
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

# What no hook of a driver holds is read by a script of its own beside its context reader.
# Adds to the payload what the driver wrote elsewhere: add_driver_facts <payload>
add_driver_facts() { :; }
# Once the journal has the payload: keep_driver_facts <payload>
keep_driver_facts() { :; }

load_driver_facts() {
    local facts
    facts=${JOURNAL_CONTEXT_USAGE_READER:-/etc/journal/context-usage.jq}
    facts=${facts%context-usage.jq}hook-facts.sh
    [ -f "$facts" ] || facts=${facts%/*}/lib/${facts##*/}
    [ ! -f "$facts" ] || . "$facts"
}

# Reads the end of a transcript once, with a marker that preserves trailing newlines in command substitution.
read_transcript() {
    [ -n "$1" ] && [ -f "$1" ] || return 1
    tail -c 262144 < "$1" && printf '.'
}

# Writes the captured transcript without its marker: save_transcript <file>
save_transcript() {
    printf '%s' "${TRANSCRIPT_END%.}" > "$1"
}

# Adds a list or an object that holds something: add_facts <key> <facts as JSON> <payload>
add_facts() {
    case "$2" in '' | '[]' | '{}') return 0 ;; esac
    printf '{"%s": %s}\n' "$1" "$2" > "$3.with-$1"
}

# The Git branch of the folder the agent works in, or the short commit of a copy on none. The branch stands in a file of
# the repository, so only a copy on none needs Git, which the folder of another user may not stop, as in a container.
print_branch() {
    local folder=$HOOK_FOLDER git head=
    [ -z "$HOOK_AGENT" ] && [ -n "$folder" ] || return 0
    while [ ! -e "$folder/.git" ]; do
        case "$folder" in /?*) folder=${folder%/*} ;; *) return 0 ;; esac
    done
    git=$folder/.git
    if [ -f "$git" ]; then
        read -r git < "$git" || return 0
        git=${git#gitdir: }
        case "$git" in /*) ;; *) git=$folder/$git ;; esac
    fi
    [ ! -f "$git/HEAD" ] || read -r head < "$git/HEAD" || :
    case "$head" in
        'ref: refs/heads/'*) printf '%s\n' "${head#ref: refs/heads/}" ;;
        ?*) ! command -v git > /dev/null 2>&1 || git_in "$HOOK_FOLDER" rev-parse --short HEAD || : ;;
    esac
}

# How far the agent's own copy lies behind the branch it was made from, at the start of a turn: the commits it misses, and
# the files both sides changed since. Only a copy the journal made names that branch. Commits that the copy and the branch
# both have under another id, after a rebase of the branch, are neither the copy's own changes nor the branch's.
add_lag() {
    local folder=$HOOK_FOLDER base commits both=''
    [ "$HOOK_MOMENT" = UserPromptSubmit ] && [ -z "$HOOK_AGENT" ] || return 0
    [ -n "$folder" ] && command -v git > /dev/null 2>&1 || return 0
    base=$(git_in "$folder" config --get "branch.$(git_in "$folder" symbolic-ref --quiet --short HEAD).journalBase") ||
        return 0
    commits=$(git_in "$folder" rev-list --count "HEAD..$base") || return 0
    if [ "$commits" -gt 0 ]; then
        { git_in "$folder" log --right-only --cherry-pick --name-only --format= "$base...HEAD" &&
            print_loose_files "$folder" "$1.git"; } | sort -u > "$1.changed" || return 0
        both=$(git_in "$folder" log --left-only --cherry-pick --name-only --format= "$base...HEAD" | sort -u |
            comm -12 "$1.changed" - | head -n "$LAG_FILES")
    fi
    jq -n --arg base "$base" --arg commit "$(git_in "$folder" rev-parse --short "$base")" --argjson commits "$commits" \
        --arg files "$both" '{journal_lag: {
            base: $base, commit: $commit, commits: $commits, files: ($files | split("\n") | map(select(. != "")))
        }}' > "$1.with-lag" || rm -f "$1.with-lag"
}

# The files on disk that differ from the last commit. Another agent may have written the Git settings of the folder, and a
# filter or a watcher in them is a program that would start here, beside the token of this agent. So Git compares with
# settings of its own, in a folder of its own: print_loose_files <folder> <folder of its own>
print_loose_files() {
    local entry common head
    entry=$(git_in "$1" rev-parse --absolute-git-dir) && [ -f "$entry/index" ] || return 0
    common=$(git_in "$1" rev-parse --path-format=absolute --git-common-dir) || return 0
    head=$(git_in "$1" rev-parse --verify HEAD) || return 0
    if mkdir -p "$2/objects/info" "$2/refs" && cp "$entry/index" "$2/index"; then
        printf 'ref: refs/heads/none\n' > "$2/HEAD"
        printf '%s\n' "$common/objects" > "$2/objects/info/alternates"
        print_file_settings "$1" > "$2/config"
        git -c core.quotePath=false --git-dir="$2" --work-tree="$1" diff --name-only --ignore-submodules=all "$head" \
            2> /dev/null || :
    fi
    rm -rf "$2"
}

# The settings of a folder that say how its files stand on disk, and nothing that names a program.
print_file_settings() {
    printf '[core]\n\trepositoryFormatVersion = 1\n[extensions]\n\tobjectFormat = %s\n[core]\n' \
        "$(git_in "$1" rev-parse --show-object-format)"
    git_in "$1" config --get-regexp '^core\.(filemode|symlinks|ignorecase|precomposeunicode|autocrlf|eol)$' |
        sed -nE 's/^core\.([a-z]+) (true|false|input|lf|crlf|native)$/\1 = \2/p'
}

# Runs Git in a folder that may belong to another user, such as in a container, without what it says on an error. Never
# for what looks at the files on disk: that is print_loose_files.
git_in() {
    local folder=$1
    shift
    git -c safe.directory='*' -c core.quotePath=false -c core.fsmonitor=false -C "$folder" "$@" 2> /dev/null
}

# Send manifests from the working folder or Git root at session start. Leave out oversized files.
add_manifests() {
    local folder=$HOOK_FOLDER top name found
    [ "$HOOK_MOMENT" = SessionStart ] && [ -z "$HOOK_AGENT" ] || return 0
    [ -n "$folder" ] && [ -d "$folder" ] || return 0
    top=$(git -c safe.directory='*' -C "$folder" rev-parse --show-toplevel 2> /dev/null) || top=$folder
    printf '{}' > "$1.manifests"
    for name in $MANIFESTS; do
        found=$folder/$name
        [ -f "$found" ] || found=$top/$name
        [ -f "$found" ] && [ -r "$found" ] && [ "$(wc -c < "$found")" -le "$MANIFEST_BYTES" ] || continue
        jq --arg name "$name" --rawfile text "$found" '. + {($name): $text}' "$1.manifests" > "$1.manifests.next" &&
            mv "$1.manifests.next" "$1.manifests" || return 0
    done
    add_facts journal_manifests "$(cat "$1.manifests")" "$1"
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

# Keeps the named files up to one byte more than can be shown. Claude already reports files in its starting repository:
#   keep_files <protocol>
keep_files() {
    local kept='' path number=0
    while IFS= read -r path; do
        if [ "$1" = claude ]; then
            crosses_repository "$HOOK_FOLDER" "${path%/*}" || continue
        fi

        if [ -z "$kept" ]; then
            kept=$(name_kept) && (umask 077 && mkdir -p "$kept") || return 1
            : > "$kept/names"
        fi

        printf '%s\n' "$path" >> "$kept/names"
        number=$((number + 1))
        [ ! -f "$path" ] || [ -L "$path" ] || head -c 1048577 < "$path" > "$kept/$number" 2> /dev/null || :
    done <<EOF
$REPLY_FOLLOWS
EOF
}

# A new file had no text before, so naming it is enough for its lines to be reported.
keep_unlined() {
    local kept
    [ -n "$HOOK_UNLINED" ] || return 0
    kept=$(name_kept) && (umask 077 && mkdir -p "$kept") || return 1
    printf '%s\n' "$HOOK_UNLINED" >> "$kept/names"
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

# In the background goes the command alone: a whole line there would keep the hook's output open until it ends, and a
# driver throws an answer away whose output does not close. The name of the folder changes, so it stays when the turn ends.
report_files() {
    local kept script=/usr/local/bin/journal-file-report
    [ -d "$(print_kept_folder)" ] && kept=$(name_kept) && [ -d "$kept" ] || return 0
    [ -z "${JOURNAL_SERVER_FOLDER:-}" ] || script=${JOURNAL_BUNDLE:-}/journal-file-report.sh
    [ -f "$script" ] && mv "$kept" "${kept%/*}/ended-${kept##*/}" || return 0
    nohup sh "$script" "${kept%/*}/ended-${kept##*/}" "$HOOK_CALL" "$HOOK_FOLDER" > /dev/null 2>&1 &
}

# A tool the user refused or interrupted never ends, so what was kept for it goes with the turn of its agent.
forget_files() {
    local kept
    for kept in "$(print_kept_folder)/$HOOK_SESSION.${HOOK_AGENT:-main}".*; do
        [ ! -d "$kept" ] || rm -rf -- "${kept:?}"
    done
}

# The folder of the call. An agent the driver runs by itself has the session of the agent that started it, so its own id
# stands in the name too. It fails for a call without a name of its own.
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

# The call's own folder names it, the same each time it is sent again, so the journal answers it once. The front door
# sees by the event which part of the journal answers.
relay_hook() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time "$4" --connect-timeout 10 --header 'Content-Type: application/json' \
        --header "Journal-Hook-Key: ${3##*/}" --header "Journal-Hook-Event: $HOOK_MOMENT" \
        --header 'Journal-Hook-Files: lines' \
        --data-binary "@$3/payload" --output "$3/reply" --write-out '%{http_code}' "$1/hooks/$2"
}

# While a journal starts it refuses the connection, breaks it off or answers 502, 503 or 504. The hook asks again every
# second until the journal is there or the time of the hook is over by the clock; the last try gets what is left of it. The
# status stands in a file of the folder: relay_until_answered <origin> <protocol> <folder> <the most seconds of one try>
relay_until_answered() {
    local end='' left limit=$4 status code attempt=0
    while :; do
        code=0
        status=
        relay_hook "$1" "$2" "$3" "$limit" > "$3/status" || code=$?
        read -r status < "$3/status" || :
        case "$code:$status" in
            1:* | 7:* | 52:* | 56:* | 0:502 | 0:503 | 0:504) ;;
            *) break ;;
        esac
        # Most hooks are answered at once, so the clock is read only from here on; the first try may have taken its time.
        [ -n "$end" ] || end=$(($(date +%s) + HOOK_SECONDS - limit))
        attempt=$((attempt + 1))
        [ "$attempt" -le "$START_SECONDS" ] || break
        sleep 1
        left=$((end - $(date +%s)))
        [ "$left" -gt 0 ] || break
        [ "$limit" -le "$left" ] || limit=$left
    done
    return "$code"
}

# Whether nothing but an answer of the journal holds what the hook is about: one of the journal's own tools, and before
# it runs only one that is always free.
goes_on_unanswered() {
    case "$HOOK_TOOL" in mcp__journal__*) ;; *) return 1 ;; esac
    [ "$1" != PreToolUse ] || is_always_free "$HOOK_TOOL"
}

explain_curl_exit() {
    case "$1" in
        28) fail "the journal did not answer in time" "$2" ;;
        *) fail "the journal could not be reached (curl exit $1)" "$2" ;;
    esac
}

# Fails for any other status than 200, with the words of the journal when it refused something:
#   verify_status <status> <the code of a failure> <the reply>
verify_status() {
    local words=''
    [ "$1" != 403 ] || [ ! -f "$3" ] || IFS= read -r words < "$3" || :
    case "$1:$words" in
        200:) ;;
        401:) fail "this session was closed, taken over, or its folder removed" "$2" ;;
        403:?*) fail "the journal refused the hook: ${words%.}" "$2" ;;
        *) fail "the journal refused the hook with status $1" "$2" ;;
    esac
}

# Reads what the journal answered, and fails when that is no reply.
read_reply() {
    local reply=
    # Most tools go on without a word, and then the reply needs no program to be read.
    {
        IFS= read -r reply || :
        case "$reply" in
            '{"exitCode":0}') REPLY_CODE=0 ;;
            journal-hook-files) REPLY_CODE=0; read_reply_files || return 1 ;;
            *) eval "$(jq -r --slurp "$REPLY_FACTS" "$1" 2> /dev/null)" ;;
        esac
    } < "$1"
    [ -n "$REPLY_CODE" ]
}

# Reads the absolute paths of a silent success. A missing or incomplete list is no reply.
read_reply_files() {
    local path=''
    while IFS= read -r path; do
        case "$path" in
            /*) REPLY_FOLLOWS="${REPLY_FOLLOWS:+$REPLY_FOLLOWS
}$path" ;;
            *) return 1 ;;
        esac
    done
    [ -z "$path" ] && [ -n "$REPLY_FOLLOWS" ]
}

play_reply() {
    HOOK_ENDED=yes
    if [ "$IN_PANIC" = yes ] && [ "$REPLY_CODE" -ne 0 ]; then
        exit 0
    fi
    [ "$REPLY_PRINTS" != true ] || jq --join-output '.stdout // empty' "$1"
    [ "$REPLY_WARNS" != true ] || jq --join-output '.stderr // empty' "$1" >&2
    exit "$REPLY_CODE"
}

fail() {
    HOOK_ENDED=yes
    printf 'journal-hook: %s.\n' "$1" >&2
    exit "$2"
}

main "$@"
