#!/bin/sh
# Shared by the project's shell scripts: reading the settings of an installation, and writing those of the .env in the
# folder a script runs in.
#   . scripts/lib/settings.sh

# The value .env gives a setting, or nothing; of the installation in the folder, or in the folder a script runs in.
#   read_setting <name> [<folder>]
read_setting() {
    sed -n "s/^$1=//p" "${2:-.}/.env" 2> /dev/null | tail -n 1
}

# The label of this installation for what a script makes in Docker; its value is empty until the database gave its id.
print_installation_label() {
    printf 'journal.installation=%s\n' "$(read_setting JOURNAL_INSTALLATION)"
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

# The rewritten copy lies beside the settings, so a stop halfway leaves nothing outside the journal's folder.
replace_setting() {
    rewrite_setting "$1" "$2" < .env > .env.rewritten && cat .env.rewritten > .env
    rm -f .env.rewritten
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

# Adds a compose file to the files Compose reads, once, after those already there.
add_compose_file() {
    local files
    files=$(read_setting COMPOSE_FILE)
    case ":${files:-compose.yaml}:" in
        *":$1:"*) return 0 ;;
    esac
    set_setting COMPOSE_FILE "${files:-compose.yaml}:$1"
}

# Takes a compose file out of the files Compose reads.
remove_compose_file() {
    local files file kept= separator=
    files=$(read_setting COMPOSE_FILE)
    case ":$files:" in *":$1:"*) ;; *) return 0 ;; esac
    while [ -n "$files" ]; do
        file=${files%%:*}
        case $files in *:*) files=${files#*:} ;; *) files= ;; esac
        [ "$file" != "$1" ] || continue
        kept=$kept$separator$file
        separator=:
    done
    set_setting COMPOSE_FILE "${kept:-compose.yaml}"
}