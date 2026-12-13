#!/bin/sh
# Stands in for an agent program: prints a line every second and asks a question, so switching screens can be tried.
set -u

main() {
    print_lines &
    ask_question
}

print_lines() {
    local count=0
    while :; do
        count=$((count + 1))
        printf 'working, line %s\n' "$count"
        sleep 1
    done
}

ask_question() {
    local answer
    printf 'What should I do next? '
    read -r answer
    kill %1 2>/dev/null
    printf '\nYou answered: %s\n' "$answer"
}

main "$@"
