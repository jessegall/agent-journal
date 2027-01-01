# Runs a command of an agent in a container that holds the linked folder and nothing else of this machine.
# Sourced by the script that fetches the work of agents.

# Runs the shell command in the folder from the image, without a network, with the file as its input. The container, and
# everything the command started, is gone at the end. The note says which repositories are there before it:
#   run_locked <folder> <journal address> <image> <name> <command> <input> <note> [installation id]
run_locked() {
    local folder=$1 origin=$2 image=$3 name=$4 command=$5 input=$6 note=$7 installation=${8:-} hidden mount
    note_git_folders "$folder" "$note" || return 1
    set -- --rm --init --interactive --name "$name" --label "$(print_folder_label "$folder")" \
        --label "$(print_origin_label "$origin")" --log-driver json-file --log-opt max-size=10m --log-opt max-file=3 \
        --pull never --network none --read-only --tmpfs /tmp:size=512m \
        --cap-drop ALL --security-opt no-new-privileges --pids-limit 512 --memory 4g \
        --user "$(id -u):$(id -g)" --env HOME=/tmp --volume "$folder:/project" --workdir /project
    [ -z "$installation" ] || set -- "$@" --label "journal.installation=$installation"
    # The keys of the links to a journal.
    for hidden in "$folder"/.journal "$folder"/.journal.bak*; do
        [ ! -d "$hidden" ] || set -- "$@" --tmpfs "/project/${hidden##*/}"
    done
    print_git_mounts "$folder" "$note" > "$note.mounts"
    while IFS= read -r mount; do set -- "$@" --mount "$mount"; done < "$note.mounts"
    docker run "$@" "$image" sh -c "$command" < "$input"
}

print_folder_label() {
    printf 'journal.folder=%s\n' "$1"
}

# The journal a command came from, as a folder may be linked to several.
print_origin_label() {
    printf 'journal.origin=%s\n' "$1"
}

# Ends each container that still runs in the folder for the journal: end_locked_commands <folder> <journal address>
end_locked_commands() {
    local container
    for container in $(docker ps --quiet --filter "label=$(print_folder_label "$1")" \
        --filter "label=$(print_origin_label "$2")"); do
        docker kill "$container" > /dev/null 2>&1
    done
    return 0
}

# Whether the folder can be given to agents: its own real path without a character Docker reads as a separator, and
# neither the user's home nor a folder around it.
is_lockable_folder() {
    local home
    case "$1" in *:* | *,*) return 1 ;; esac
    home=$(cd "$HOME" && pwd -P)
    [ "$(cd "$1" 2> /dev/null && pwd -P)" = "$1" ] || return 1
    case "$home/" in
        "${1%/}/"*) return 1 ;;
    esac
}
