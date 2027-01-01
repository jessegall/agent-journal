# Clears what is left in Docker beside the journal: containers in its group that are none of its services, the images of
# earlier versions, and the build files no build needs any more. Sourced by update.sh and install.sh, after docker-removal.sh and settings.sh.

# The gigabytes the build of a new version needs free.
BUILD_SPACE_NEEDED=3

# The most the build files of a machine with only the journal may hold, the caches of the package managers included.
BUILD_CACHE_MOST=20GB

# Removes the images of every earlier version and the build files nobody used for the given time.
clear_old_versions() {
    local project
    project=$(read_compose_project) || return 0
    [ -n "$project" ] || return 0
    remove_stray_containers "$project"
    remove_previous_tags
    remove_unnamed_images "$project"
    clear_build_files "$project" "$1"
    has_build_space || clear_all_build_files "$project"
}

# Removes the containers that stand in the journal's group while Compose did not start them, such as one made by hand from
# an image of the journal: Compose numbers the containers of every service, and these have no number.
remove_stray_containers() {
    local id name number
    [ -n "$1" ] || return 0
    docker ps -a --filter "label=com.docker.compose.project=$1" \
        --format '{{.ID}} {{.Names}} {{.Label "com.docker.compose.container-number"}}' 2> /dev/null |
        while read -r id name number; do
            [ -z "$number" ] || continue
            ! docker rm -f --volumes "$id" > /dev/null 2>&1 || print_text update.stray_container_removed name "$name"
        done
}

# The name Compose gives this installation.
read_compose_project() {
    docker compose config 2> /dev/null | sed -n 's/^name: //p'
}

# Takes the :previous tag off every image an update kept to go back to.
remove_previous_tags() {
    local service image
    docker compose config 2> /dev/null | list_built_images | while read -r service image; do
        docker image rm "$image:previous" > /dev/null 2>&1 || :
    done
}

# Removes the layers nobody used for the given time and leaves the caches of the package managers, so the next build
# compiles only what changed. Build files do not say which project made them: beside other projects only layers unused
# for a week go, so a build of another project stays as quick as it was: clear_build_files <project> <unused for>
clear_build_files() {
    local unused_for=168h most=
    if hold_only_journal "$1"; then
        unused_for=$2
        most=$BUILD_CACHE_MOST
    fi
    docker builder prune -af --filter type=regular --filter "until=$unused_for" > /dev/null 2>&1 || :
    # An older Docker names the most it keeps another way.
    [ -z "$most" ] || docker builder prune -af --max-used-space "$most" > /dev/null 2>&1 ||
        docker builder prune -af --keep-storage "$most" > /dev/null 2>&1 || :
}

# Removes every build file, on a disk too full for a build where only the journal builds.
clear_all_build_files() {
    ! hold_only_journal "$1" || docker builder prune -af > /dev/null 2>&1 || :
}

# Whether the disk Docker builds on has room for a new version; yes as well when that disk cannot be read from here.
has_build_space() {
    local free
    free=$(read_free_gigabytes)
    [ -z "$free" ] || [ "$free" -ge "$BUILD_SPACE_NEEDED" ]
}

# The whole gigabytes free where Docker keeps its images; nothing when Docker runs on another machine.
read_free_gigabytes() {
    local folder
    folder=$(docker info --format '{{.DockerRootDir}}' 2> /dev/null) || return 0
    [ -d "$folder" ] || return 0
    df -Pk "$folder" 2> /dev/null | print_free_gigabytes
}

# The whole gigabytes free in what df -Pk printed, read from standard input.
print_free_gigabytes() {
    local kilobytes
    sed -n '2s/^.* \([0-9][0-9]*\)  *[0-9][0-9]*% .*$/\1/p' | while read -r kilobytes; do
        echo $((kilobytes / 1024 / 1024))
    done
}
