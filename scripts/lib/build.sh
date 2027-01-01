#!/bin/sh
# Lets a build of the journal's images give way to the journal that runs. Sourced by update.sh, the installer and
# installer/lib/build-in-k3s.sh.

# The percent of a disk in use from which images nothing uses go before a build.
FULL_DISK_PERCENT=80

# The slice of systemd that BuildKit and its build steps run in. A dash in the name would put it inside another slice.
BUILD_SLICE=journalbuild.slice

# The label .github/scripts/build-images.sh gives each image a release publishes.
READY_MADE_LABEL=journal.image=ready-made

# The jobs a build may run on a machine with this many processors, when it has two to four: half of them. Nothing on any
# other.
count_build_jobs() {
    case $1 in
        2 | 3) echo 1 ;;
        4) echo 2 ;;
    esac
}

# Weighs the build's slice lowest for processor and disk and keeps it to half the processors and half the memory; fails
# without systemd. The memory limit slows the build and never kills it, and needs swap to move what does not fit, so a
# machine without enough swap gets none: limit_build_slice <processors>
limit_build_slice() {
    local quota='' memory
    command -v systemctl > /dev/null 2>&1 && command -v systemd-run > /dev/null 2>&1 || return 1
    [ -z "$(count_build_jobs "$1")" ] || quota=$(($1 * 50))%
    memory=$(read_build_memory_limit)
    systemctl --no-ask-password set-property --runtime "$BUILD_SLICE" CPUWeight=1 IOWeight=1 "CPUQuota=$quota" \
        "MemoryHigh=${memory:-infinity}" > /dev/null 2>&1 &&
        systemd-run --no-ask-password --scope --quiet --collect --slice="$BUILD_SLICE" true > /dev/null 2>&1
}

# Half the memory of the machine, when its swap is at least as large as that.
read_build_memory_limit() {
    local name value total=0 swap=0
    while read -r name value _; do
        case $name in
            MemTotal:) total=$value ;;
            SwapTotal:) swap=$value ;;
        esac
    done < "${JOURNAL_MEMORY_FACTS:-/proc/meminfo}"
    [ "$total" -eq 0 ] || [ "$swap" -lt $((total / 2)) ] || echo "$((total / 2))K"
}

# Whether the disk the folder is on is fuller than a build should find it.
is_disk_crowded() {
    local used
    used=$(df -Pk "$1" 2> /dev/null | sed -n '2s/^.* \([0-9][0-9]*\)% .*$/\1/p')
    [ -n "$used" ] && [ "$used" -gt "$FULL_DISK_PERCENT" ]
}

# Builds the services named in the file, a service and its image a line. On a machine with two to four processors they
# are built one at a time with half of those; elsewhere all at once. A runner, when named, runs each build:
#   build_compose_images <file> [runner]
build_compose_images() {
    local jobs service runner=${2:-}
    clear_dangling_images
    jobs=$(count_build_jobs "$(docker info --format '{{.NCPU}}' 2> /dev/null)")
    if [ -z "$jobs" ]; then
        $runner docker compose build
        return
    fi
    export JOURNAL_BUILD_JOBS="$jobs"
    while read -r service _; do
        $runner docker compose build "$service" < /dev/null || return 1
    done < "$1"
}

# Removes the images without a name that the project built or a release was downloaded with; Docker keeps one a
# container uses: remove_unnamed_images <project>
remove_unnamed_images() {
    local label
    for label in "com.docker.compose.project=$1" "$READY_MADE_LABEL"; do
        docker image prune -f --filter "label=$label" > /dev/null 2>&1 || :
    done
}

# Takes the images of this installation that lost their name off a full disk. Docker keeps one a container uses.
clear_dangling_images() {
    local folder project
    folder=$(docker info --format '{{.DockerRootDir}}' 2> /dev/null) || return 0
    [ -d "$folder" ] && is_disk_crowded "$folder" || return 0
    project=$(docker compose config 2> /dev/null | sed -n 's/^name: //p')
    [ -z "$project" ] || remove_unnamed_images "$project"
}

# The tag of the app's image: the commit, with a mark of the installed extensions when it holds any, so the app with an
# extension stands beside the one without it: print_app_tag <release> <commit>
print_app_tag() {
    local list=$1/extensions/installed.json mark
    if [ ! -f "$list" ] || ! grep -q '"package"' "$list"; then
        printf '%s\n' "$2"
        return
    fi
    mark=$(sha256_of "$list")
    printf '%s-%.12s\n' "$2" "$mark"
}

# Takes the journal's images that no workload and no pod names off a full k3s, keeping those of the installed release,
# of the one about to be built and the way back: clear_unused_k3s_images <registry> <commit>
clear_unused_k3s_images() {
    local root='' used installed image
    is_disk_crowded "${JOURNAL_K3S_DATA:-/var/lib/rancher}" || return 0
    used=$(kubectl get deployments,statefulsets,daemonsets,cronjobs,jobs,pods --all-namespaces -o json 2> /dev/null |
        HOME=/dev/null jq -r '.. | .image? // empty') || return 0
    [ -n "$used" ] || return 0
    installed=$(read_installed_commit)
    [ "$(id -u)" -eq 0 ] || root=sudo
    $root k3s ctr images ls -q 2> /dev/null | while read -r image; do
        case $image in
            "$1/app:"* | "$1/credentials:"* | "$1/web:"* | "$1/hooks:"* | "$1/tunnel:"*) ;;
            *) continue ;;
        esac
        case ${image##*:} in
            "$installed" | "$installed"-* | "$2" | "$2"-* | previous) continue ;;
        esac
        printf '%s\n' "$used" | grep -qxF -- "$image" ||
            $root k3s ctr images rm "$image" < /dev/null > /dev/null 2>&1 || :
    done
}
