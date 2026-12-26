#!/bin/sh
# A docker that answers from a recording: each recorded call is a numbered folder in FAKE_DOCKER_STATE/answers.
# Its marker files (serves, stops, cuts, once, while, holds) say how the call is answered; @FOLDER@ in an output is
# the folder the call ran in, and a recorded argument @ANY@ matches any value, such as a temporary path. Installed under another name, such as kubectl, a call's first argument is that name.
set -eu

NEW_LINE='
'

main() {
    local state=${FAKE_DOCKER_STATE:?Name the fake docker state folder in FAKE_DOCKER_STATE.} response
    [ "${0##*/}" = docker ] || set -- "${0##*/}" "$@"
    printf '%s\n' "$*" >> "$state/calls.log"
    response=$(find_response "$state" "$@") || refuse_call "$@"
    if [ -f "$response/holds" ]; then
        hold_call "$state" "$response"
        response=$(find_response "$state" "$@") || refuse_call "$@"
    fi
    if [ -f "$response/cuts" ]; then
        cut_script "$state" "$response"
    fi
    sed "s|@FOLDER@|$PWD|g" "$response/output"
    cat "$response/error" >&2
    if [ -f "$response/serves" ]; then
        serve_up_page "$state"
    fi
    if [ -f "$response/stops" ]; then
        stop_up_page "$state"
    fi
    finish_response "$response"
}

# Prints the folder of the first recorded call with exactly these arguments. A recording holds many calls, so reading and
# comparing them starts no program of its own.
find_response() {
    local state=$1 requested folder
    shift
    requested=$(printf '%s\n' "$@")
    for folder in "$state"/answers/*; do
        read_recorded "$folder/arguments"
        match_arguments "$RECORDED" "$requested" || continue
        [ ! -f "$folder/while" ] || [ -e "$(cat "$folder/while")" ] || continue
        echo "$folder"
        return 0
    done
    return 1
}

# Reads the recorded arguments into RECORDED, one on each line, without the empty lines at their end.
read_recorded() {
    local line
    RECORDED=
    while IFS= read -r line || [ -n "$line" ]; do
        RECORDED="$RECORDED$line$NEW_LINE"
    done < "$1"
    while [ "${RECORDED%"$NEW_LINE"}" != "$RECORDED" ]; do
        RECORDED=${RECORDED%"$NEW_LINE"}
    done
}

# Whether the recorded arguments are the requested ones, each @ANY@ standing for any one argument.
match_arguments() {
    local recorded=$1 requested=$2
    [ "$recorded" != "$requested" ] || return 0
    case $recorded in *@ANY@*) ;; *) return 1 ;; esac
    while match_argument "${recorded%%"$NEW_LINE"*}" "${requested%%"$NEW_LINE"*}"; do
        if ! has_more "$recorded" || ! has_more "$requested"; then
            ! has_more "$recorded" && ! has_more "$requested"
            return
        fi
        recorded=${recorded#*"$NEW_LINE"}
        requested=${requested#*"$NEW_LINE"}
    done
    return 1
}

match_argument() {
    [ "$1" = @ANY@ ] || [ "$1" = "$2" ]
}

# Whether another argument follows the first.
has_more() {
    case $1 in *"$NEW_LINE"*) return 0 ;; esac
    return 1
}

refuse_call() {
    echo "The recording has no response for: ${0##*/} $*" >&2
    exit 99
}

# Waits, once, until the test releases the world or takes it away, and says that a call is held meanwhile.
hold_call() {
    local waited=0
    rm -rf -- "$2"
    : > "$1/held"
    while [ -d "$1" ] && [ ! -f "$1/released" ] && [ "$waited" -lt 150 ]; do
        sleep 0.1
        waited=$((waited + 1))
    done
}

# Kills the script that runs, leaving its traps unrun, and gives no response; the cut happens once.
cut_script() {
    rm -rf "$2"
    kill -KILL "$(cat "$1/script.pid")"
    exit 137
}

# Ends with the recorded exit code; a response given once is gone after it.
finish_response() {
    local code
    code=$(cat "$1/exit")
    if [ -f "$1/once" ]; then
        rm -rf "$1"
    fi
    exit "$code"
}

# What a started journal does: response /up on the port the .env of this folder names. The page goes with the test that
# made this world, also when that one is killed.
serve_up_page() {
    local port page owner ready line
    port=$(sed -n 's/^APP_PORT=//p' .env | tail -n 1)
    owner=$(cat "$1/owner.pid")
    ready="$1/server-ready-$$"
    mkfifo "$ready"
    php -S "127.0.0.1:$port" "$1/router.php" >/dev/null 2>"$ready" </dev/null &
    page=$!
    echo "$page" >> "$1/servers.pid"
    # Docker's reply and the health check describe the same server. Wait for its socket before reporting the reply.
    {
        while IFS= read -r line <&3; do
            case "$line" in *'Development Server'*'started') break ;; esac
        done
        cat <&3 >/dev/null &
    } 3<"$ready"
    rm "$ready"
    (
        while kill -0 "$page" && kill -0 "$owner"; do sleep 0.1; done
        kill -0 "$owner" || kill -KILL "$page"
    ) > /dev/null 2>&1 < /dev/null &
}

# What a stopped or broken journal does: no longer response on its port. A script that lets nothing break it off gives
# that to the page as well, so only a kill ends it.
stop_up_page() {
    local pid
    [ -f "$1/servers.pid" ] || return 0
    while read -r pid; do
        kill -KILL "$pid" 2>/dev/null || true
    done < "$1/servers.pid"
    : > "$1/servers.pid"
}

main "$@"
