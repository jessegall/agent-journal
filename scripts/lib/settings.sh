#!/bin/sh
# Shared by the project's shell scripts: reading and writing the settings of the .env in the folder a script runs in.
#   . scripts/lib/settings.sh

# The value .env gives a setting, or nothing.
read_setting() {
    sed -n "s/^$1=//p" .env | tail -n 1
}

# The option that turns on the arrangement's services: a contained installation also runs the contained profile.
compose_profiles() {
    [ "$(read_setting AGENTS_ARRANGEMENT)" != contained ] || echo "--profile contained"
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
    local rewritten SETTING_NAME=$1 SETTING_VALUE=$2
    export SETTING_NAME SETTING_VALUE
    rewritten=$(mktemp)
    awk -f scripts/lib/set-setting.awk .env > "$rewritten" && cat "$rewritten" > .env
    rm -f "$rewritten"
}

# Takes a setting out of .env, keeping its owner and mode.
remove_setting() {
    local kept
    grep -q "^$1=" .env || return 0
    kept=$(mktemp)
    { grep -v "^$1=" .env || true; } > "$kept" && cat "$kept" > .env
    rm -f "$kept"
}

# Adds a compose file to COMPOSE_FILE once, after the files compose reads by default when the setting is unset.
use_compose_file() {
    local files
    files=$(read_setting COMPOSE_FILE)
    [ -n "$files" ] || files=$(list_default_compose_files)
    case ":$files:" in *":$1:"*) return 0 ;; esac
    set_setting COMPOSE_FILE "$files:$1"
}

list_default_compose_files() {
    if [ -f compose.override.yaml ]; then echo compose.yaml:compose.override.yaml; else echo compose.yaml; fi
}

# Writes a new random key of 32 bytes, base64, into a setting that has none yet; a key already set is kept.
keep_random_key() {
    [ -n "$(read_setting "$1")" ] && return 0
    set_setting "$1" "$(openssl rand -base64 32)"
}
