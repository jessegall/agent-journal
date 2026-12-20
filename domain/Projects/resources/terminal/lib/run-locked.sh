# Runs a command of an agent in a container that holds the linked folder and nothing else of this machine.
# Sourced by the script that fetches the work of agents.

# Runs the shell command in the folder from the image, without a network, with the file as its input. The container, and
# everything the command started, is gone at the end.
run_locked() {
    local folder=$1 image=$2 name=$3 command=$4 input=$5 hidden
    set -- --rm --init --interactive --name "$name" --label "$(print_folder_label "$folder")" --pull never --network none \
        --read-only --tmpfs /tmp:size=512m --cap-drop ALL --security-opt no-new-privileges --pids-limit 512 --memory 4g \
        --user "$(id -u):$(id -g)" --env HOME=/tmp --volume "$folder:/project" --workdir /project
    # The keys of the links to a journal.
    for hidden in "$folder"/.journal "$folder"/.journal.bak*; do
        [ ! -d "$hidden" ] || set -- "$@" --tmpfs "/project/${hidden##*/}"
    done
    if [ -d "$folder/.git" ]; then
        protect_git_settings "$folder"
        set -- "$@" --volume "$folder/.git:/project/.git"
        for hidden in config hooks modules worktrees; do
            set -- "$@" --volume "$folder/.git/$hidden:/project/.git/$hidden:ro"
        done
    fi
    docker run "$@" "$image" sh -c "$command" < "$input"
}

# Git runs the programs its settings name, also when the user looks at a change, so a command may only read them. Each
# has to be there before it can be mounted.
protect_git_settings() {
    mkdir -p "$1/.git/hooks" "$1/.git/modules" "$1/.git/worktrees"
    [ -e "$1/.git/config" ] || : > "$1/.git/config"
}

print_folder_label() {
    printf 'journal.folder=%s\n' "$1"
}

# Ends each container that still runs for the folder.
end_locked_commands() {
    local container
    for container in $(docker ps --quiet --filter "label=$(print_folder_label "$1")"); do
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
