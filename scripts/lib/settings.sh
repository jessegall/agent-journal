#!/bin/sh
# Shared by the project's shell scripts: reading and writing the settings of the .env in the folder a script runs in.
#   . scripts/lib/settings.sh

# The value .env gives a setting, or nothing.
read_setting() {
    sed -n "s/^$1=//p" .env | tail -n 1
}

# Writes a setting into .env, replacing the line that sets it or adding one; the value never shows in a program's
# arguments, and .env keeps its owner and mode.
set_setting() {
    if grep -q "^$1=" .env; then
        replace_setting "$1" "$2"
    else
        printf '%s=%s\n' "$1" "$2" >> .env
    fi
}

replace_setting() {
    local rewritten
    rewritten=$(mktemp)
    rewrite_setting "$1" "$2" < .env > "$rewritten" && cat "$rewritten" > .env
    rm -f "$rewritten"
}

# The lines read from standard input with the one that sets the setting set to the value.
rewrite_setting() {
    local line
    while IFS= read -r line || [ -n "$line" ]; do
        case $line in
            "$1="*) printf '%s=%s\n' "$1" "$2" ;;
            *) printf '%s\n' "$line" ;;
        esac
    done
}
