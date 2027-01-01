#!/bin/sh
# Reads the hook of a driver with what is new in its transcript, and keeps how far that was read. One jq does both, as
# each program costs a tool time. Sourced by journal-hook.sh.

NEWLINE='
'
TAB='	'
RETURN=$(printf '\r')

# What a driver's context reader found, as the hook names it: a number of tokens, or the tokens with the context's
# window, the effort, the limits of the subscription, what the agent wrote, the driver's own prompts on a schedule and
# the messages it gave the agent.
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
        journal_shown_messages: .shownMessages,
        journal_interrupted: .interrupted
    } | with_entries(select(.value))
    else {journal_context_tokens: .} end'

# What the scripts need of a hook and what goes to the journal, as shell assignments, from the hook, the new end of the
# transcript and what the driver reports elsewhere. HOOK_UNLINED holds the new files Claude lists of a shell line
# without their lines, 64 at most. A look counts only when it is one at the transcript of this very hook.
READ_HOOK='def unlined: ([.tool_response | objects | .bashEditDiff | objects] | first // {}) as $edit
        | [$edit.files[]? | select(.hunks? | length > 0) | .filePath] as $lined
        | [$edit.createdFiles[]? | strings | select(startswith("/") and (contains("\n") | not))] - $lined
        | .[:64] | join("\n");
    def panic: .tool_input.command? | strings
        | capture("^\\s*journal panic\\s+(\"(?<double>[^\"`$\\\\\n]+)\"|\u0027(?<single>[^\u0027\n]+)\u0027)\\s*$")
        | .double // .single;
    . as $received
    | (try fromjson catch null) as $body
    | (if $body | type == "object" then $body else {} end) as $hook
    | (($hook.session_id | text) == $session) as $isSession
    | ($isSession and ($hook.transcript_path | text) == $transcript) as $isTranscript
    | ($isTranscript and ($hook.agent_id | text) == $agent) as $isAgent
    | ($last + "\n") as $seen
    | ($start == "0" or ($looked | startswith($seen))) as $goesOn
    | (if $isAgent and $goesOn then $looked | if $start == "0" then . else .[($seen | length):] end | split("\n")[:-1]
        else [] end) as $lines
    | (if $readsUsage != "yes" then {} else
        [try ($lines[-100:] | map(fromjson? // empty) | found) catch empty] | first // {} end) as $found
    | (if $isTranscript then $known | fromjson? // {} else {} end
        | if $found.compacted? then del(.journal_context_tokens) else . end) as $kept
    | ($found | facts) as $usage
    | ($kept + ($usage | del(.journal_texts, .journal_tool_failures, .journal_scheduled_prompts,
        .journal_shown_messages))) as $keeps
    | (if $isSession then $reported | fromjson? // {} else {} end
        | {
            journal_context_percent: .percent,
            journal_context_window: .window,
            journal_model: .model,
            journal_effort: .effort,
            journal_compact_window: .compact,
            journal_usage_limits: .limits
        } | with_entries(select(.value != null))) as $told
    | [$lines | news($hook)] as $news
    | (if $type == "MessageDisplay" then {textId: $hook.message_id, index: $hook.index, words: $hook.delta}
        else $hook + $kept + $usage + $told + ($news | newsFacts)
        | ([.journal_context_window, ($window | tonumber? // null)] | map(select(. != null)) | min) as $full
        | if $full == null then . else .journal_context_window = $full end end) as $payload
    | @sh "HOOK_READ=\(if $body | type == "object" then "yes" else "raw" end)",
      @sh "PAYLOAD=\(if $body | type == "object" then $payload | tojson else $received end)",
      @sh "LOOK_IS_SESSION=\($isSession)",
      @sh "LOOK_IS_TRANSCRIPT=\($isTranscript)",
      @sh "LOOK_IS_AGENT=\($isAgent)",
      @sh "LOOK_GOES_ON=\($goesOn)",
      @sh "LOOK_BYTES=\($lines | map(utf8bytelength + 1) | add // 0)",
      ((if $lines == [] then $last else $lines[-1][-64:] end)
        | @sh "LOOK_LAST=\(.)", @sh "LOOK_LAST_BYTES=\(utf8bytelength)"),
      @sh "LOOK_KNOWN=\($keeps | tojson)",
      @sh "LOOK_NEWS=\($news | join("\n"))",
      ($hook
        | @sh "HOOK_KEY=journal.\($process).\(now * 1000000 | floor)",
          @sh "HOOK_UNLINED=\(unlined)",
          @sh "HOOK_MOMENT=\(.hook_event_name | text)",
          @sh "HOOK_AGENT=\(.agent_id | text)",
          @sh "HOOK_SESSION=\(.session_id | text)",
          @sh "HOOK_TRANSCRIPT=\(.transcript_path | text)",
          @sh "HOOK_FOLDER=\(.cwd | text)",
          @sh "HOOK_TOOL=\(.tool_name | text)",
          @sh "HOOK_CALL=\(.tool_use_id | text)",
          @sh "HOOK_PANIC=\([panic] | first // "")",
          @sh "HOOK_OPENS_SETTINGS=\(.prompt | text | gsub("^\\s+|\\s+$"; "") == "/journal")")'

# The most bytes read of a transcript that was not looked at before, from its end.
FIRST_LOOK_BYTES=262144

# What no hook of a driver holds is read by a script of its own beside its context reader. FIND_NEWS gives a line for
# each fact in the new lines of the transcript, but for those the journal has already, whose ids stand in the files.
FIND_NEWS=empty
# Makes of those lines the facts that go along with the hook as they are.
NEWS_FACTS='{}'
WANTS_TEXTS=no
TOLD_FILE=/dev/null SENT_FILE=/dev/null PRINTED_FILE=/dev/null
# Whether what was found has to be looked for again, as it did not reach the journal.
LOOK_HOLDS=no
FACTS_WAIT=no
BRANCH_CHANGED=no

# Names the files and what is looked for, before the hook is read.
prepare_driver_news() { :; }
# Adds to the payload what was found in LOOK_NEWS.
add_driver_facts() { :; }
# Once the journal has the payload.
keep_driver_facts() { :; }
# The transcript the hook's agent writes itself, and whether the context use of the session stands in it.
find_transcript() { OWN_TRANSCRIPT=$LOOK_TRANSCRIPT READS_USAGE=yes; }

# The folder that keeps how far the transcripts of the chat were read.
find_look_folder() {
    LOOK_FOLDER=${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}
    [ -z "${JOURNAL_SESSION_FILE:-}" ] || LOOK_FOLDER=${JOURNAL_SESSION_FILE%/*}
    [ -d "$LOOK_FOLDER" ] || mkdir -p "$LOOK_FOLDER" 2> /dev/null || :
}

load_driver_facts() {
    local facts
    facts=${JOURNAL_CONTEXT_USAGE_READER:-/etc/journal/context-usage.jq}
    facts=${facts%context-usage.jq}hook-facts.sh
    [ -f "$facts" ] || facts=${facts%/*}/lib/${facts##*/}
    [ ! -f "$facts" ] || . "$facts"
}

# Reads the hook on the standard input, with what is new in the transcript beside it. The path of a transcript stands in
# the hook, which only jq reads. So the transcript of the last hook is looked at, whose path and end were kept, and what
# was found counts when this hook turns out to be of the same one: read_hook <type>
read_hook() {
    exec 4<&0
    find_look_folder
    LOOK_SESSION='' LOOK_TRANSCRIPT='' LOOK_AGENT='' LOOKED=no
    if [ "$1" != MessageDisplay ] && [ -f "$LOOK_FOLDER/.looks-at" ]; then
        {
            IFS= read -r LOOK_SESSION && IFS= read -r LOOK_TRANSCRIPT && IFS= read -r LOOK_AGENT || :
        } < "$LOOK_FOLDER/.looks-at"
    fi
    prepare_driver_news
    find_look
    # What a tool is about to do is written down before the answer ends, so nothing new can matter yet.
    case "$1" in PreToolUse | MessageDisplay) LOOK_FILE='' ;; esac
    read_facts "$1" || return 1
    [ "$1" != MessageDisplay ] && [ "$HOOK_READ" = yes ] && [ -n "$HOOK_TRANSCRIPT$HOOK_SESSION" ] || return 0
    read_missed "$1"
}

# Reads again when the hook is of another transcript than the last one, or of one that was not looked at before. A tool
# leaves what is new in one that was looked at before to the next hook of the same agent, which costs it no program.
read_missed() {
    local is_first=no had_look=$LOOK_FILE same=$LOOK_IS_TRANSCRIPT same_agent=$LOOK_IS_AGENT
    if [ -n "$had_look" ] && [ "$same_agent$LOOK_GOES_ON" = truetrue ]; then
        LOOKED=yes
        return 0
    fi
    LOOK_SESSION=$HOOK_SESSION LOOK_TRANSCRIPT=$HOOK_TRANSCRIPT LOOK_AGENT=$HOOK_AGENT
    find_look
    [ "$same_agent" = true ] || note_transcript
    if [ "$1" = PreToolUse ]; then
        LOOK_FILE=''
    elif [ -n "$LOOK_FILE" ] && [ "$same_agent" != true ]; then
        # Known, but not the one that was looked at.
        case "$1" in PostToolUse*) LOOK_FILE='' ;; esac
    elif [ -s "$OWN_TRANSCRIPT" ]; then
        is_first=yes
    fi
    if [ "$is_first" = yes ]; then
        LOOK_FILE=$OWN_TRANSCRIPT
        LOOK_END=$(($(wc -c < "$LOOK_FILE") - FIRST_LOOK_BYTES))
        [ "$LOOK_END" -gt 0 ] || LOOK_END=0
        LOOK_LAST='' LOOK_LAST_BYTES=0 LOOK_START=0
    fi
    if [ -z "$LOOK_FILE" ]; then
        [ "$same" != true ] && [ -z "$had_look" ] || return 0
        [ "$LOOK_KNOWN" != '{}' ] || [ -f "$(print_report_file)" ] || return 0
    fi
    exec 4<<EOF
$PAYLOAD
EOF
    read_facts "$1" || return 0
    [ -z "$LOOK_FILE" ] || LOOKED=yes
}

# Fills in what the shell needs of the hook, and the payload, from the hook on the fourth input and the transcript from
# the place of the last look: read_facts <type>
read_facts() {
    local looked reader find_usage='' line reported
    # A driver that reports its model, its effort, its context and its limits elsewhere, such as Claude in its status
    # line, leaves them in a file per session.
    reported=$(print_report_file)
    [ -n "$LOOK_SESSION" ] && [ -f "$reported" ] || reported=/dev/null
    reader=${JOURNAL_CONTEXT_USAGE_READER:-/etc/journal/context-usage.jq}
    if [ -n "$LOOK_FILE" ] && [ "$READS_USAGE" = yes ] && [ -f "$reader" ]; then
        while IFS= read -r line || [ -n "$line" ]; do
            find_usage="$find_usage$line$NEWLINE"
        done < "$reader"
    fi
    if [ -n "$LOOK_FILE" ]; then
        looked=$((LOOK_START == 0 ? LOOK_END + 1 : LOOK_END - LOOK_LAST_BYTES))
        HOOK_FACTS=$(tail -c "+$looked" "$LOOK_FILE" 2> /dev/null |
            ask_jq "$1" /dev/fd/3 "$reported" "${find_usage:-empty}" 3<&0 <&4) || return 1
    else
        HOOK_FACTS=$(ask_jq "$1" /dev/null "$reported" empty <&4) || return 1
    fi
    # Anything else than the facts is never run as such, and a second reading that finds no hook changes nothing.
    case "$HOOK_READ:$HOOK_FACTS" in
        "yes:HOOK_READ='raw'"*) return 1 ;;
        *":HOOK_READ='"*) eval "$HOOK_FACTS" ;;
        *) return 1 ;;
    esac
}

# Prints the facts of the hook on its input: ask_jq <type> <new part of the transcript> <report> <finds the usage>
ask_jq() {
    HOME=/dev/null jq -Rrs --arg type "$1" --rawfile looked "$2" --rawfile reported "$3" --arg process "$$" \
        --arg session "$LOOK_SESSION" --arg transcript "$LOOK_TRANSCRIPT" --arg agent "$LOOK_AGENT" \
        --arg start "$LOOK_START" --arg last "$LOOK_LAST" --arg known "$LOOK_KNOWN" --arg readsUsage "$READS_USAGE" \
        --arg window "${JOURNAL_CONTEXT_WINDOW:-}" --arg texts "$WANTS_TEXTS" --rawfile told "$TOLD_FILE" \
        --rawfile sent "$SENT_FILE" --rawfile printed "$PRINTED_FILE" "
            def text: if type == \"string\" then . else \"\" end;
            def found: $4
            ; def facts: $CONTEXT_FACTS; def news(\$hook): $FIND_NEWS; def newsFacts: $NEWS_FACTS;
            $READ_HOOK" 2> /dev/null
}

# The report of the status line for this session. An agent without a window has no status line: a report that stands there
# is of the terminal that had the session before, and is never read.
print_report_file() {
    if [ -e "$LOOK_FOLDER/headless" ]; then
        printf '/dev/null\n'
    else
        printf '%s\n' "${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}/$LOOK_SESSION.json"
    fi
}

# Finds how far the last look came at the transcript in LOOK_TRANSCRIPT, or at that of the native agent in LOOK_AGENT.
# No file to look at means that none was looked at before.
find_look() {
    LOOK_FILE='' LOOK_KNOWN='{}' LOOK_START=0 LOOK_END=0 LOOK_LAST='' LOOK_LAST_BYTES=0 LOOK_COMMIT='' LOOK_SHORT=''
    find_transcript
    [ -n "$LOOK_TRANSCRIPT" ] || return 0
    read_look "$LOOK_TRANSCRIPT" || LOOK_START=0
    if [ "$OWN_TRANSCRIPT" != "$LOOK_TRANSCRIPT" ]; then
        read_look "$OWN_TRANSCRIPT" || LOOK_START=0
    fi
    [ "$LOOK_START" = 0 ] || [ ! -s "$OWN_TRANSCRIPT" ] || LOOK_FILE=$OWN_TRANSCRIPT
}

# Reads what was kept of the last look; what is known of the use is that of the session: read_look <transcript>
read_look() {
    local path='' known='' commit='' short='' file="$LOOK_FOLDER/look-${1##*/}.json"
    [ -f "$file" ] || return 1
    {
        IFS= read -r path && IFS= read -r LOOK_END && IFS= read -r LOOK_LAST_BYTES && IFS= read -r LOOK_LAST &&
            IFS= read -r known && IFS= read -r commit && IFS= read -r short || short=''
    } < "$file"
    case "$path:$LOOK_END$LOOK_LAST_BYTES" in "$1:"*[!0-9]* | "$1:") return 1 ;; "$1:"*) ;; *) return 1 ;; esac
    LOOK_START=1
    [ -n "$known" ] || known='{}'
    [ "$1" != "$LOOK_TRANSCRIPT" ] || { LOOK_KNOWN=$known LOOK_COMMIT=$commit LOOK_SHORT=$short; }
}

# Keeps which transcript the next hook most likely is of. A native agent without a transcript of its own changes
# nothing.
note_transcript() {
    [ -n "$HOOK_TRANSCRIPT" ] && { [ -z "$HOOK_AGENT" ] || [ -s "$OWN_TRANSCRIPT" ]; } || return 0
    case "$HOOK_SESSION$HOOK_TRANSCRIPT$HOOK_AGENT" in *"$NEWLINE"*) return 0 ;; esac
    [ -d "$LOOK_FOLDER" ] || return 0
    (umask 077 && printf '%s\n' "$HOOK_SESSION" "$HOOK_TRANSCRIPT" "$HOOK_AGENT" > "$LOOK_FOLDER/.looks-at") \
        2> /dev/null || :
}

# Keeps how far this look came, for the next one to go on from there: keep_look <file>
keep_look() {
    [ -d "$LOOK_FOLDER" ] || return 0
    [ "$LOOK_BYTES" -gt 0 ] || [ "$BRANCH_CHANGED" = yes ] || return 0
    (umask 077 && printf '%s\n' "$OWN_TRANSCRIPT" "$((LOOK_END + LOOK_BYTES))" "$LOOK_LAST_BYTES" "$LOOK_LAST" \
        "$LOOK_KNOWN" "$LOOK_COMMIT" "$LOOK_SHORT" > "$1") 2> /dev/null
}

# Has jq add a fact to the payload, as an object with its key. Only jq writes JSON here, and what it cannot read or
# write leaves the payload as it was, so the fact waits: add_fact <what makes the object> [<more arguments of jq>...]
add_fact() {
    local fact=$1 whole
    shift
    [ "$HOOK_READ" = yes ] || return 1
    whole=$(HOME=/dev/null jq -c "$@" ". + ($fact)" 2> /dev/null <<EOF
$PAYLOAD
EOF
    ) || return 1
    case "$whole" in '{'*'}') PAYLOAD=$whole ;; *) return 1 ;; esac
}
