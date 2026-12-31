#!/bin/sh
# Answers in place of curl for a journal that has nothing new, on the clock of count-waiter.sh. A question that waits
# moves that clock on by as long as it may wait: idle-journal.sh <arguments of curl>
set -u

main() {
    local now headers=/dev/null url='' limit=0 status=''
    read -r now < "$TRIAL/clock"
    while [ "$#" -gt 0 ]; do
        case "$1" in
            --dump-header) headers=$2 && shift ;;
            -m) limit=$2 && shift ;;
            --write-out) status=204 && shift ;;
            --output | --config | --max-time | --connect-timeout | --max-redirs | --request | --data) shift ;;
            -*) ;;
            *) url=$1 ;;
        esac
        shift
    done
    case "$url" in
        */terminal-work/*) hold_question "$now" "$limit" ;;
        */hooks/journal/processes)
            printf 'HTTP/1.1 204\r\nJournal-Work-Signal: %064d:1\r\n' 0 > "$headers"
            printf 204
            ;;
        */projects/bundles/work) printf '{"pack":null,"receive":null}' ;;
        */terminal-commands) printf '{}' ;;
        *) printf '%s' "$status" ;;
    esac
}

# Ends as curl does: 0 after the 25 seconds the journal holds a question, 28 when it may wait less: <now> <seconds>
hold_question() {
    local waited=$2 rest
    [ "$waited" -lt 25 ] || waited=25
    echo "$(($1 + waited))" > "$TRIAL/clock"
    [ "$(($1 + waited))" -lt "$UNTIL" ] || kill "$DRIVER" 2> /dev/null
    # What runs beside the waiter gets some time of the ordinary clock, and most before the count begins.
    if [ "$1" -lt "$FROM" ]; then rest=0.7; else rest=0.2; fi
    PATH=$REAL_PATH sleep "$rest"
    printf '1 %s.01' "$waited"
    [ "$waited" -eq 25 ] || exit 28
}

main "$@"
