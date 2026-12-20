# Clears what earlier versions left in Docker: their images, and the build files no build needs any more.
# Sourced by update.sh, after docker-removal.sh and settings.sh.

# The gigabytes the build of a new version needs free.
BUILD_SPACE_NEEDED=3

# Removes the images of every earlier version and the build files nobody used for the given time.
clear_old_versions() {
    local project
    project=$(read_compose_project) || return 0
    [ -n "$project" ] || return 0
    remove_previous_tags
    docker image prune -f --filter "label=com.docker.compose.project=$project" > /dev/null 2>&1 || :
    clear_build_files "$project" "$1"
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

# Build files do not say which project made them: beside other projects only those unused for a week go, so a build of
# another project stays as quick as it was.
clear_build_files() {
    local unused_for=168h
    ! hold_only_journal "$1" || unused_for=$2
    docker builder prune -af --filter "until=$unused_for" > /dev/null 2>&1 || :
}

# Whether the disk Docker builds on has room for a new version; yes as well when that disk cannot be read from here.
has_build_space() {
    local free
    free=$(read_free_gigabytes)
    [ -z "$free" ] || [ "$free" -ge "$BUILD_SPACE_NEEDED" ]
}

# The whole gigabytes free where Docker keeps its images; nothing when Docker runs on another machine.
read_free_gigabytes() {
    local folder kilobytes
    folder=$(docker info --format '{{.DockerRootDir}}' 2> /dev/null) || return 0
    [ -d "$folder" ] || return 0
    df -Pk "$folder" 2> /dev/null | sed -n '2s/^.* \([0-9][0-9]*\)  *[0-9][0-9]*% .*$/\1/p' | while read -r kilobytes; do
        echo $((kilobytes / 1024 / 1024))
    done
}
