# Looks at the folder chosen for the journal: a journal already there is only deleted after the user looked at it and
# said so, and never when it changed since. Sourced by install.sh after the installer's screens.

# Makes the folder free for the new journal, or keeps a journal the user confirmed to replace until every later check
# passed. Ends with 1 when the user goes back to choose another folder, and 2 when Docker cannot say which journal it is.
clear_chosen_folder() {
    local release=$1 folder=$2 notice= facts answer
    while :; do
        is_folder_free "$folder" && return 0
        if ! holds_journal "$folder"; then
            ask_about_folder "$release" install-folder-in-use "$(folder_values "$folder")" > /dev/null || :
            return 1
        fi
        facts=$(journal_facts "$folder") || return 2
        answer=$(ask_about_folder "$release" install-existing "$(existing_values "$facts" "$notice")") || return 1
        [ "$answer" = replace ] || return 1
        notice=
        confirm_replacement "$release" "$facts" || continue
        if [ "$(journal_facts "$folder")" = "$facts" ]; then
            remember_replacement "$folder" "$facts"
            return 0
        fi
        notice='The journal in this folder changed. Look at it again.'
    done
}

# A folder that is not there, or an empty one, which is taken away so the release can be put in its place.
is_folder_free() {
    [ -e "$1" ] || [ -L "$1" ] || return 0
    [ ! -L "$1" ] && [ -d "$1" ] && rmdir "$1" 2> /dev/null
}

# A folder the installer made: a journal with settings of its own and the commit it installed, and no checkout somebody
# works in; another Compose application never counts as one.
holds_journal() {
    [ ! -L "$1" ] && [ -f "$1/compose.yaml" ] && [ ! -e "$1/.git" ] &&
        grep -q '^COMPOSE_PROJECT_NAME=.' "$1/.env" 2> /dev/null &&
        grep -qE '^[0-9a-f]{40}$' "$1/.installed-commit" 2> /dev/null
}

# What is compared right before the journal is deleted: its name, folder, Docker, version and the work agents have there.
journal_facts() {
    local daemon
    daemon=$(docker info --format '{{.ID}}' 2> /dev/null) || return 1
    jq -cn --arg name "$(installation_name "$1")" --arg folder "$(cd -P "$1" && pwd -P)" --arg daemon "$daemon" \
        --arg version "$(cat "$1/.installed-commit" 2> /dev/null)" --arg work "$(agent_work "$1")" \
        '{name: $name, folder: $folder, daemon: $daemon, version: $version, work: $work}'
}

# The projects agents have files of, or that they made files of their own; nothing when they have none there.
agent_work() {
    local projects
    projects=$(find "$1/projects" -mindepth 1 -maxdepth 1 ! -name '.*' 2> /dev/null | sort |
        awk -F / '{ names = names separator $NF; separator = ", " } END { print names }')
    if [ -n "$projects" ]; then
        printf 'Projects: %s\n' "$projects"
    elif [ -n "$(list_agent_storage "$1")" ]; then
        printf 'Files that agents made\n'
    fi
}

# Asks before the journal is deleted, and a second time when agents have work there. Ends with 1 when it is kept.
confirm_replacement() {
    local release=$1 values
    values=$(existing_values "$2" '')
    [ "$(ask_about_folder "$release" install-replace "$values")" = replace ] || return 1
    [ -n "$(printf '%s\n' "$2" | jq -r .work)" ] || return 0
    [ "$(ask_about_folder "$release" install-review "$values")" = delete ]
}

folder_values() {
    jq -cn --arg folder "$1" '{existing_folder: $folder}'
}

existing_values() {
    printf '%s\n' "$1" | jq -c --arg notice "$2" \
        '{existing_name: .name, existing_folder: .folder, existing_work: .work, existing_notice: $notice}'
}

# Shows the question with its values filled in and prints the answer's key; ends with 1 on Esc.
ask_about_folder() {
    local release=$1 screen=$2 values answer status=0
    values="$(dirname "$(install_place_file)")/$screen.json"
    write_findings "$values" "$3"
    answer=$(screen_run "$release/installer/menus/$screen.json" "$values" < /dev/tty 2> /dev/tty) || status=1
    rm -f -- "$values"
    printf '%s\n' "$answer" | jq -r '.key // ""'
    return "$status"
}

# Keeps the folder and what the user looked at, so the journal is deleted only after every later check.
remember_replacement() {
    local folder
    folder=$(replacement_folder)
    printf '%s\n' "$1" > "$folder/replaced-folder"
    printf '%s\n' "$2" > "$folder/replaced-facts"
}

# Deletes the journal the user confirmed for this folder, when it is still as the user saw it; ends with 1 when the user
# confirmed none here, and stops when it changed since.
replace_confirmed_journal() {
    local folder
    folder=$(replacement_folder)
    [ "$(cat "$folder/replaced-folder" 2> /dev/null)" = "$1" ] || return 1
    [ "$(journal_facts "$1")" = "$(cat "$folder/replaced-facts")" ] ||
        fail "The journal in $1 changed after you confirmed replacing it, so nothing was deleted: run the install line again."
    remove_journal "$1" || fail "The journal in $1 could not be deleted: check that Docker is running, then run the install line again."
}

replacement_folder() {
    local folder
    folder="${INSTALL_WORK:-$(dirname "$(install_place_file)")}/replacement"
    mkdir -p "$folder" && chmod 700 "$folder" && printf '%s\n' "$folder"
}

# Deletes the journal with its containers and volumes.
remove_journal() {
    (cd "$1" && docker compose down --volumes --remove-orphans) > /dev/null 2>&1 || return 1
    rm -rf -- "$1"
}
