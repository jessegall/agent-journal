#!/bin/sh
# Sends the hook to the journal, reads the reply and gives it to the driver. Sourced by journal-hook.sh; needs
# signed-request.sh and hook-transcript.sh.

# The journal's reply as shell assignments: one JSON object whose texts, when given, are strings and whose exit code is
# one a driver knows; nothing for any other.
REPLY_FACTS='if length == 1 then .[0] else empty end
    | select((.stdout // "" | type) == "string" and (.stderr // "" | type) == "string")
    | select(.exitCode == 0 or .exitCode == 1 or .exitCode == 2)
    | @sh "REPLY_CODE=\(.exitCode)",
      @sh "REPLY_FOLLOWS=\(.follows // [] | map(strings | select(startswith("/") and (contains("\n") | not))) | join("\n"))",
      @sh "REPLY_PRINTS=\(.stdout // "")",
      @sh "REPLY_WARNS=\(.stderr // "")",
      @sh "REPLY_HELD=\(.held == true)"'

# Keeps the hook as the driver gave it, before any fact is added.
keep_plain_hook() {
    PLAIN_PAYLOAD=$PAYLOAD
}

# Never may a fact that was added cost the hook its answer: refused with it, the hook goes once more without. What was
# found then counts as not sent, and waits for a later hook: relay_with_facts <origin> <protocol> <seconds of one try>
relay_with_facts() {
    relay_until_answered "$@" || return
    case "$STATUS" in 400 | 413 | 422 | 500) ;; *) return 0 ;; esac
    [ "$HOOK_READ" = yes ] && drop_added_facts || return 0
    FACTS_WAIT=yes
    relay_until_answered "$@"
}

# The call has a key of its own, the same each time it is sent again, so the journal answers it once. The front door
# sees by the event which part of the journal answers. Prints the reply and, on a line of its own, the status.
relay_hook() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time "$3" --connect-timeout 10 --header 'Content-Type: application/json' \
        --header "Journal-Hook-Key: $HOOK_KEY" --header "Journal-Hook-Event: $HOOK_MOMENT" \
        --header 'Journal-Hook-Files: lines' \
        --data-binary @/dev/fd/3 --write-out '\n%{http_code}' "$1/hooks/$2" 3<<EOF
$PAYLOAD
EOF
}

# While a journal starts it refuses the connection, breaks it off or answers 502, 503 or 504. The hook asks again every
# second until the journal is there or the time of the hook is over by the clock; the last try gets what is left of it.
# The answer stands in REPLY and STATUS: relay_until_answered <origin> <protocol> <the most seconds of one try>
relay_until_answered() {
    local end='' left limit=$3 answer code attempt=0
    while :; do
        code=0
        answer=$(relay_hook "$1" "$2" "$limit") || code=$?
        STATUS=${answer##*"$NEWLINE"}
        STATUS=${STATUS:-000}
        REPLY=${answer%"$NEWLINE"*}
        case "$code:$STATUS" in
            1:* | 7:* | 52:* | 56:* | 0:502 | 0:503 | 0:504) ;;
            *) break ;;
        esac
        # Most hooks are answered at once, so the clock is read only from here on; the first try may have taken its
        # time.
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

# Leaves in the payload only what the driver gave, under another key, as the journal knows the first one. It fails when
# nothing was added.
drop_added_facts() {
    local plain
    plain=$(HOME=/dev/null jq -c 'with_entries(select(.key | startswith("journal_") | not))' 2> /dev/null <<EOF
$PLAIN_PAYLOAD
EOF
    ) || return 1
    [ -n "$plain" ] && [ "$plain" != "$PAYLOAD" ] || return 1
    PAYLOAD=$plain
    HOOK_KEY=$HOOK_KEY.plain
}

# Reads what the journal answered, and fails when that is no reply. Most answers need no program to be read.
read_reply() {
    case "$REPLY" in
        '{"exitCode":0}') REPLY_CODE=0 ;;
        "journal-hook-files$NEWLINE"*) REPLY_CODE=0; read_reply_files || return 1 ;;
        *) read_spoken_reply || eval "$(printf '%s' "$REPLY" | HOME=/dev/null jq -r --slurp "$REPLY_FACTS" 2> /dev/null)" ;;
    esac
    [ -n "$REPLY_CODE" ]
}

# Reads the absolute paths of a silent success. A missing or incomplete list is no reply.
read_reply_files() {
    local path paths
    case "$REPLY" in *"$NEWLINE") ;; *) return 1 ;; esac
    paths=${REPLY#*"$NEWLINE"}
    while IFS= read -r path; do
        case "$path" in
            /*) REPLY_FOLLOWS="${REPLY_FOLLOWS:+$REPLY_FOLLOWS$NEWLINE}$path" ;;
            *) return 1 ;;
        esac
    done <<EOF
${paths%"$NEWLINE"}
EOF
}

# Reads a reply with one text, as the journal writes it. It fails for any other, which is left to jq.
read_spoken_reply() {
    local text
    case "$REPLY" in
        '{"stdout":"'*'","exitCode":'[012]'}') text=${REPLY#'{"stdout":"'} ;;
        '{"stderr":"'*'","exitCode":'[012]'}') text=${REPLY#'{"stderr":"'} ;;
        *) return 1 ;;
    esac
    decode_text "${text%'","exitCode":'?'}'}" || return 1
    case "$REPLY" in '{"stdout"'*) REPLY_PRINTS=$DECODED ;; *) REPLY_WARNS=$DECODED ;; esac
    text=${REPLY%?}
    REPLY_CODE=${text##*:}
}

# Leaves in DECODED the words of a text in JSON, cut at each backslash. It fails for a sign the shell cannot write and
# where the text ends early: decode_text <text>
decode_text() {
    local IFS='\' piece is_plain=yes words=''
    set -f
    # shellcheck disable=SC2086
    set -- $1.
    set +f
    for piece in "$@"; do
        if [ "$is_plain" = yes ]; then
            is_plain=no
            case "$piece" in *'"'*) return 1 ;; esac
        else
            case "$piece" in
                '') piece='\' is_plain=yes ;;
                n*) piece=$NEWLINE${piece#n} ;;
                t*) piece=$TAB${piece#t} ;;
                r*) piece=$RETURN${piece#r} ;;
                /*) ;;
                '"'*) ;;
                u0022*) piece="\"${piece#u0022}" ;;
                u0026*) piece="&${piece#u0026}" ;;
                u0027*) piece="'${piece#u0027}" ;;
                u003[Cc]*) piece="<${piece#u003?}" ;;
                u003[Ee]*) piece=">${piece#u003?}" ;;
                *) return 1 ;;
            esac
            case "${piece#?}" in *'"'*) return 1 ;; esac
        fi
        words=$words$piece
    done
    DECODED=${words%.}
}

play_reply() {
    HOOK_ENDED=yes
    if [ "$IN_PANIC" = yes ] && [ "$REPLY_CODE" -ne 0 ]; then
        [ "$REPLY_HELD" = true ] || exit 0
        # An agent held to talking gets no panic: it ends here, so a slow journal opens nothing.
        end_panic
    fi
    printf '%s' "$REPLY_PRINTS"
    [ -z "$REPLY_WARNS" ] || printf '%s' "$REPLY_WARNS" >&2
    exit "$REPLY_CODE"
}

fail() {
    HOOK_ENDED=yes
    printf 'journal-hook: %s.\n' "$1" >&2
    exit "$2"
}
