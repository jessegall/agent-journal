# Looks at the folder chosen for the journal: a journal already there is only replaced after the user looked at it and
# said so, and never when it changed since. It is kept beside its folder until the new one is installed, and put back
# when that fails. Sourced by install.sh after the installer's screens.

# Makes the folder free for the new journal, or keeps a journal the user confirmed to replace until every later check
# passed. Ends with 1 when the user goes back to choose another folder, and 2 when Docker cannot say which journal it is.
clear_chosen_folder() {
    local release=$1 folder=$2 notice= facts INSTALL_RELEASE=$1
    # A replacement that was cut off, such as by a machine that went down, is ended first.
    end_replacement "$folder" > /dev/null || :
    while :; do
        is_folder_free "$folder" && return 0
        if is_unfinished_journal "$folder"; then
            # Resume keeps it, and Start over here has deleted it: either way the folder is ready for the install.
            confirm_folder_use "$release" install-unfinished "$(build_folder_values "$folder")"
            return
        fi
        if ! is_journal_folder "$folder"; then
            confirm_folder_use "$release" install-folder-in-use "$(build_folder_values "$folder")" || :
            return 1
        fi
        facts=$(list_journal_facts "$folder") || return 2
        confirm_folder_use "$release" install-existing "$(build_existing_values "$facts" "$notice")" || return 1
        notice=
        confirm_replacement "$release" "$facts" || continue
        if [ "$(list_journal_facts "$folder")" = "$facts" ]; then
            remember_replacement "$folder" "$facts"
            return 0
        fi
        notice=$(print_text existing.changed)
    done
}

# A folder that is not there, or an empty one, which is taken away so the release can be put in its place.
is_folder_free() {
    [ -e "$1" ] || [ -L "$1" ] || return 0
    [ ! -L "$1" ] && [ -d "$1" ] && rmdir "$1" 2> /dev/null
}

# A folder the installer made: a journal with settings of its own and the commit it installed, and no checkout somebody
# works in; another Compose application never counts as one.
is_journal_folder() {
    [ ! -L "$1" ] && [ -f "$1/compose.yaml" ] && [ ! -e "$1/.git" ] &&
        grep -q '^COMPOSE_PROJECT_NAME=.' "$1/.env" 2> /dev/null &&
        grep -qE '^[0-9a-f]{40}$' "$1/.installed-commit" 2> /dev/null
}

# The port the journal in the folder answers at, finished or not; nothing without a journal there.
find_journal_port() {
    is_journal_folder "$1" || is_unfinished_journal "$1" || return 0
    read_setting APP_PORT "$1"
}

# Whether something else than the journal in the folder listens on the port: that journal gives it back when replaced.
is_port_taken_by_others() {
    [ "$1" != "$(find_journal_port "$2")" ] && is_port_taken "$1"
}

# Keeps that this run made the folder, and the first of its parents it made too, so an install that is stopped before it
# finishes takes them away again.
remember_made_folder() {
    mkdir -p "$INSTALL_WORK" && printf '%s\n%s\n' "$1" "$2" > "$INSTALL_WORK/made-folder"
}

# The highest folder of the path that is not there yet, which the install makes with its parents below it.
find_missing_folder() {
    local folder=$1
    while [ ! -d "$(dirname "$folder")" ]; do
        folder=$(dirname "$folder")
    done
    printf '%s\n' "$folder"
}

# Deletes the empty folders the install made above its own, up to the first one it made.
remove_made_parents() {
    local folder=$1 top=$2
    while [ "$folder" != "$top" ] && [ "${folder#"$top"/}" != "$folder" ]; do
        folder=$(dirname "$folder")
        rmdir -- "$folder" 2> /dev/null || return 0
    done
}

# Takes away the folder this run made when its install did not finish, with the containers and volumes it started,
# also when it was stopped before its settings were written; a folder the run found, or a finished install, stays.
remove_made_folder() {
    local folder top
    folder=$(sed -n 1p "$INSTALL_WORK/made-folder" 2> /dev/null) || return 0
    top=$(sed -n 2p "$INSTALL_WORK/made-folder")
    rm -f -- "$INSTALL_WORK/made-folder"
    [ -d "$folder" ] && [ ! -L "$folder" ] || return 0
    ! is_journal_folder "$folder" || return 0
    print_text existing.removing_unfinished folder "$folder"
    remove_unfinished_journal "$folder" || rm -rf -- "${folder:?}"
    remove_made_parents "$folder" "${top:-$folder}"
}

# Takes the unfinished install in the folder down with its containers, volumes, the images it built and the build cache
# they left, and deletes the folder.
remove_unfinished_journal() {
    is_unfinished_journal "$1" || return 1
    (cd "$1" && docker compose down --volumes --remove-orphans) > /dev/null 2>&1 || :
    remove_built_images "$1"
    rm -rf -- "${1:?}"
}

# The images the install in the folder added: the journal's own, and every image its services use that Docker did not
# hold before the install began; then the build cache no image uses any more. An image that was there before stays.
remove_built_images() {
    local project image
    project=$(read_setting COMPOSE_PROJECT_NAME "$1")
    [ -n "$project" ] || return 0
    docker image rm -f "$project-app" "$project-credentials" "$project-web" > /dev/null 2>&1 || :
    for image in $(list_added_images "$1"); do
        docker image rm "$image" > /dev/null 2>&1 || :
    done
    docker builder prune -f > /dev/null 2>&1 || :
}

# The images Docker held before the install downloads or builds any, so a stopped install removes only those it added;
# a try again keeps the record of the first try, and a list that could not be read whole is not kept.
remember_images_before() {
    local record=$INSTALL_WORK/images-before
    [ ! -f "$record" ] || return 0
    mkdir -p "$INSTALL_WORK" && docker image ls -q --no-trunc > "$record.new" 2> /dev/null && mv "$record.new" "$record" || :
}

# The images the services of the install in the folder use that Docker did not hold before the install, by their ids;
# none when the install kept no record of what was there.
list_added_images() {
    local image id
    [ -f "${INSTALL_WORK:-}/images-before" ] || return 0
    for image in $( (cd "$1" && docker compose config --images) 2> /dev/null); do
        id=$(docker image inspect -f '{{.Id}}' "$image" 2> /dev/null) || continue
        grep -qx "$id" "$INSTALL_WORK/images-before" || printf '%s\n' "$image"
    done
}

# Start over here, on the unfinished install screen: asks once, then deletes the unfinished install, so the folder is
# free for a new one; Keep it goes back to the question.
action_start_over() {
    local folder
    folder=$(HOME=/dev/null jq -r '.existing_folder' "$2")
    run_screen_alone "$INSTALL_RELEASE/installer/menus/install-start-over.json" "$2" || return 3
    remove_unfinished_journal "$folder"
}

# A folder the installer made for a journal whose install did not finish: its settings name the journal's repository,
# and its commit is not written; another Compose application never counts as one.
is_unfinished_journal() {
    [ ! -L "$1" ] && [ -f "$1/compose.yaml" ] && [ ! -e "$1/.git" ] && [ ! -s "$1/.installed-commit" ] &&
        grep -q '^COMPOSE_PROJECT_NAME=.' "$1/.env" 2> /dev/null && grep -q '^JOURNAL_REPOSITORY=.' "$1/.env" 2> /dev/null
}

# What is compared right before the journal is deleted: its name, folder, Docker, version and the work agents have there.
list_journal_facts() {
    local daemon
    daemon=$(docker info --format '{{.ID}}' 2> /dev/null) || return 1
    HOME=/dev/null jq -cn --arg name "$(find_installation_name "$1")" --arg folder "$(cd -P "$1" && pwd -P)" --arg daemon "$daemon" \
        --arg version "$(cat "$1/.installed-commit" 2> /dev/null)" --arg work "$(list_agent_work "$1")" \
        '{name: $name, folder: $folder, daemon: $daemon, version: $version, work: $work}'
}

# The projects agents have files of, or that they made files of their own; nothing when they have none there.
list_agent_work() {
    local projects
    projects=$(find "$1/projects" -mindepth 1 -maxdepth 1 ! -name '.*' 2> /dev/null | sort | join_names)
    if [ -n "$projects" ]; then
        print_text existing.agent_projects projects "$projects"
    elif [ -n "$(list_agent_storage "$1")" ]; then
        print_text existing.agent_files
    fi
}

# The last part of each path read from standard input, joined by commas.
join_names() {
    local path names= separator=
    while IFS= read -r path; do
        names=$names$separator${path##*/}
        separator=', '
    done
    printf '%s\n' "$names"
}

# Asks before the journal is deleted, and a second time when agents have work there. Ends with 1 when it is kept.
confirm_replacement() {
    local release=$1 values
    values=$(build_existing_values "$2" '')
    confirm_folder_use "$release" install-replace "$values" || return 1
    [ -n "$(printf '%s\n' "$2" | HOME=/dev/null jq -r .work)" ] || return 0
    confirm_folder_use "$release" install-review "$values"
}

build_folder_values() {
    HOME=/dev/null jq -cn --arg folder "$1" '{existing_folder: $folder}'
}

build_existing_values() {
    printf '%s\n' "$1" | HOME=/dev/null jq -c --arg notice "$2" \
        '{existing_folder: .folder, existing_work: .work, existing_notice: $notice}'
}

# Shows the question with its values filled in; ends with 0 when the user goes on, and 1 when the user keeps what is
# there or presses Esc.
confirm_folder_use() {
    local release=$1 screen=$2 values status=0
    values="$(dirname "$(print_location_file)")/$screen.json"
    write_findings "$values" "$3"
    run_screen_alone "$release/installer/menus/$screen.json" "$values" || status=$?
    rm -f -- "$values"
    return "$status"
}

# Keeps the folder and what the user looked at, so the journal is deleted only after every later check.
remember_replacement() {
    local folder
    folder=$(print_replacement_folder)
    printf '%s\n' "$1" > "$folder/replaced-folder"
    printf '%s\n' "$2" > "$folder/replaced-facts"
}

# Sets the journal the user confirmed for this folder aside, when it is still as the user saw it; ends with 1 when the
# user confirmed none here, and stops when it changed since.
replace_confirmed_journal() {
    local folder
    folder=$(print_replacement_folder)
    [ "$(cat "$folder/replaced-folder" 2> /dev/null)" = "$1" ] || return 1
    [ "$(list_journal_facts "$1")" = "$(cat "$folder/replaced-facts")" ] ||
        fail "$(print_text existing.changed_after folder "$1")"
    set_journal_aside "$1" || fail "$(print_text existing.not_stopped folder "$1")"
}

print_replacement_folder() {
    local folder
    folder="${INSTALL_WORK:-$(dirname "$(print_location_file)")}/replacement"
    mkdir -p "$folder" && chmod 700 "$folder" && printf '%s\n' "$folder"
}

# Where the journal of the folder is kept until the new one is installed.
print_aside_folder() {
    printf '%s.replaced\n' "$1"
}

# Stops the journal and moves it beside its folder with its data; the new one gets another Compose name, so their
# containers and volumes stay apart. Ends with 1 when it cannot be stopped or moved.
set_journal_aside() {
    local folder=$1 aside
    aside=$(print_aside_folder "$folder")
    [ ! -e "$aside" ] || return 1
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$folder" > "$INSTALL_WORK/replaced"
    (cd "$folder" && docker compose down --remove-orphans) > /dev/null 2>&1 || return 1
    remove_updater_service "journal-updater-$(find_installation_name "$folder")"
    mv -- "$folder" "$aside" && relist_installation "$folder" "$aside"
}

# Ends the replacement this run started and did not end.
end_started_replacement() {
    [ ! -f "$INSTALL_WORK/replaced" ] || end_replacement "$(cat "$INSTALL_WORK/replaced")"
}

# Deletes the journal that was set aside once the new one in the folder is installed, and puts it back otherwise;
# nothing when none is being replaced. Ends with 1 when it could not be deleted.
end_replacement() {
    local folder=$1 aside status=0
    aside=$(print_aside_folder "$folder")
    is_journal_folder "$aside" || [ -f "${INSTALL_WORK:-}/replaced" ] || return 0
    if is_journal_folder "$aside" && is_journal_folder "$folder"; then
        delete_replaced_journal "$aside" || status=1
    else
        return_replaced_journal "$folder" "$aside"
    fi
    rm -f -- "${INSTALL_WORK:-}/replaced"
    return "$status"
}

# Deletes the journal with its containers, its volumes and the images it built.
delete_replaced_journal() {
    local name
    name=$(find_installation_name "$1")
    (cd "$1" && docker compose down --volumes --remove-orphans) > /dev/null 2>&1 || return 1
    docker image rm -f "$name-app" "$name-credentials" "$name-web" > /dev/null 2>&1 || :
    rm -rf -- "$1" && unlist_installation "$1"
}

# Puts the journal back in its folder, in place of what the install left there, and starts it again.
return_replaced_journal() {
    local folder=$1 aside=$2
    print_text existing.returning folder "$folder"
    if is_journal_folder "$aside"; then
        [ ! -e "$folder" ] || remove_unfinished_journal "$folder" || rm -rf -- "${folder:?}"
        mv -- "$aside" "$folder" && relist_installation "$aside" "$folder"
    fi
    start_returned_journal "$folder" || print_text existing.not_started folder "$folder"
}

# Starts the journal with its own settings, whatever was chosen for the new one, and its updater with it.
start_returned_journal() (
    unset APP_PORT JOURNAL_NAME JOURNAL_SYSTEM_BRIDGE JOURNAL_REACH JOURNAL_DOMAIN
    cd "$1" || exit 1
    docker compose up -d --no-build > /dev/null 2>&1 || exit 1
    install_updater "$1" > /dev/null 2>&1 || :
)
