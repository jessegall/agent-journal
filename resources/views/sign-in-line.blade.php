#!/bin/sh
# Sends one sign-in of this machine to the journal, once, after a yes in the terminal. The key goes through a pipe, never
# a command line, a variable or a file.
set -u

ADDRESS={!! escapeshellarg($address) !!}
LINE={{ $number }}
NAME_QUESTION={!! escapeshellarg($nameQuestion) !!}
KEY_QUESTION={!! escapeshellarg($keyQuestion) !!}
NOTHING_FOUND={!! escapeshellarg($nothingFound) !!}
NO_TERMINAL={!! escapeshellarg($noTerminal) !!}
NOT_TAKEN={!! escapeshellarg($notTaken) !!}

main() {
    local found
    found=$(list_sign_ins | sed -n "${LINE}p")
    [ -n "$found" ] || stop_script "$NOTHING_FOUND"
    has_terminal || stop_script "$NO_TERMINAL"
    confirm_sign_in "$(print_username "$found")" || exit 0
    send_sign_in "$(print_username "$found")" "$(print_server "$found")" || stop_script "$NOT_TAKEN"
    echo
}

stop_script() {
    printf '%s\n' "$1" >&2
    exit 1
}

print_username() {
    printf '%s\n' "$1" | cut -f1
}

print_server() {
    printf '%s\n' "$1" | cut -f2
}

# Whether somebody sits at a terminal this script can ask, as it comes through a pipe itself.
has_terminal() {
    { : > /dev/tty; } 2> /dev/null
}

confirm_sign_in() {
    local reply=
    print_question "$1" > /dev/tty
    read -r reply < /dev/tty
    [ "$reply" = y ] || [ "$reply" = Y ]
}

# The question with the user name in its place, or the one for a service that keeps no name.
print_question() {
    if [ -z "$1" ]; then
        printf '%s ' "$KEY_QUESTION"
        return
    fi
    printf '%s%s%s ' "${NAME_QUESTION%%:username*}" "$1" "${NAME_QUESTION#*:username}"
}

# The key travels only through the pipe into curl and the one-time code only through descriptor 3, so neither shows in a
# command line; curl reads no config file (-q), goes through no proxy and prints no body of a refusal.
send_sign_in() {
    print_key "$LINE" | tr -d '\r\n' | curl -q --silent --show-error --fail --noproxy '*' --max-time 40 --request POST \
        --header "Accept: application/json" --header @/dev/fd/3 --data-urlencode "username=$1" \
        --data-urlencode "server=$2" --data-urlencode "key@-" "$ADDRESS" 3<<'CODE'
Authorization: Bearer {!! $code !!}
CODE
}

@foreach ($scripts as $functions)
{!! $functions !!}
@endforeach

main "$@"
