#!/bin/sh
# Builds the journal's images on a machine without Docker and gives them to its k3s. BuildKit, which Docker builds
# with too, runs only while this script does, and gives way to what runs on the machine. Reads the GitHub key for private packages, which may be empty, from its
# standard input. Runs as root:
#   sh build-in-k3s.sh <release folder> <registry> <commit>
#   sh build-in-k3s.sh <release folder> <registry> <commit> app    the app's image alone, as for an extension
#   sh build-in-k3s.sh clear
set -eu

BUILDKIT_VERSION=v0.35.2

# Where BuildKit and what it built before stay between two builds, so an update builds only what changed.
STORE=${JOURNAL_BUILD_STORE:-/var/lib/journal-build}

main() {
    local scripts release registry commit only
    scripts=$(cd "$(dirname "$0")/../.." && pwd)
    if [ "$1" = clear ]; then
        rm -rf -- "$STORE"
        return 0
    fi
    release=$1 registry=$2 commit=$3 only=${4:-}
    JOURNAL_GITHUB_KEY=$(cat)
    JOURNAL_TEXTS=$scripts/resources/terminal/texts.tsv
    # shellcheck disable=SC1091
    . "$scripts/scripts/lib/jq.sh"
    # shellcheck disable=SC1091
    . "$scripts/resources/terminal/lib/texts.sh"
    # shellcheck disable=SC1091
    . "$scripts/scripts/lib/build.sh"
    JOBS=$(count_build_jobs "$(nproc)")
    CGROUP=
    umask 077
    mkdir -p "$STORE"
    # A build that was cut off left its work behind; the installer runs one build at a time.
    rm -rf -- "$STORE"/build.*
    WORK=$(mktemp -d "$STORE/build.XXXXXXXX")
    BUILDER=
    trap stop_builder EXIT
    trap 'exit 1' HUP INT TERM
    provide_buildkit
    start_builder
    build_image "$release" "$registry" "$(print_app_tag "$release" "$commit")" app app --opt target=app \
        --opt build-arg:VITE_REVERB_APP_KEY=journal6
    [ "$only" = app ] || build_other_images "$release" "$registry" "$commit"
    run_buildctl prune --keep-duration 168h > /dev/null 2>&1 || :
}

build_other_images() {
    local release=$1 registry=$2 commit=$3
    build_image "$release" "$registry" "$commit" credentials app --opt target=credentials
    build_image "$release" "$registry" "$commit" web web
    build_image "$release" "$registry" "$commit" hooks hooks ${JOBS:+--opt "build-arg:BUILD_JOBS=$JOBS"}
    build_image "$release" "$registry" "$commit" tunnel app --opt target=tunnel
    build_image "$release" "$registry" "$commit" artifact-viewer hooks --opt target=artifact-viewer \
        ${JOBS:+--opt "build-arg:BUILD_JOBS=$JOBS"}
}

# Puts BuildKit's pinned release on the PATH, downloaded once and checked against its digest.
provide_buildkit() {
    local tools machine sum
    tools=$STORE/buildkit-$BUILDKIT_VERSION
    if [ ! -d "$tools" ]; then
        case "$(uname -m)" in
            x86_64 | amd64) machine=amd64 sum=4c4f173e211d644cc02b04f6af5701d570888edcc28509e2b2835fa1cff49b67 ;;
            aarch64 | arm64) machine=arm64 sum=57def7822b3159b49843bcce41adde80f5622d0f28352acd5779a082b6ab9eb1 ;;
            *) stop "$(print_text install.buildkit_none processor "$(uname -m)")" ;;
        esac
        curl -fsSL --retry 3 --connect-timeout 15 -o "$WORK/buildkit.tar.gz" \
            "https://github.com/moby/buildkit/releases/download/$BUILDKIT_VERSION/buildkit-$BUILDKIT_VERSION.linux-$machine.tar.gz"
        [ "$(sha256_of "$WORK/buildkit.tar.gz")" = "$sum" ] || stop "$(print_text install.buildkit_changed)"
        mkdir "$WORK/buildkit"
        tar -xzf "$WORK/buildkit.tar.gz" -C "$WORK/buildkit"
        rm -rf -- "$STORE"/buildkit-*
        mv "$WORK/buildkit" "$tools"
    fi
    PATH=$tools/bin:$PATH
    export PATH
}

# Starts BuildKit at the lowest priority and waits until it answers. On a machine with two to four processors it runs
# one build step at a time.
start_builder() {
    local tries=0
    set -- buildkitd --root "$STORE/cache" --addr "unix://$WORK/buildkit.sock" --containerd-worker=false \
        --oci-worker=true --oci-worker-net=host
    [ -z "$JOBS" ] || set -- "$@" --oci-max-parallelism 1
    ! command -v ionice > /dev/null 2>&1 || set -- ionice -c 2 -n 7 "$@"
    if limit_build_slice "$(nproc)"; then
        CGROUP=$BUILD_SLICE
        set -- systemd-run --scope --quiet --collect --slice="$BUILD_SLICE" "$@"
    fi
    nice -n 19 "$@" > "$WORK/buildkit.log" 2>&1 &
    BUILDER=$!
    until run_buildctl debug workers > /dev/null 2>&1; do
        tries=$((tries + 1))
        if [ "$tries" -gt 60 ] || ! kill -0 "$BUILDER" 2> /dev/null; then
            tail -n 5 "$WORK/buildkit.log" >&2
            stop "$(print_text install.buildkit_not_started)"
        fi
        sleep 1
    done
}

# Builds one image with BuildKit's options and gives it to k3s:
#   build_image <release> <registry> <tag> <name> <folder of its Dockerfile in .docker> [options...]
build_image() {
    local release=$1 image=$2/$4:$3 name=$4 recipe=$1/.docker/$5
    shift 5
    # An earlier try of this tag may have built the image already.
    ! holds_image "$image" || { protect_image "$image" && return 0; }
    run_buildctl build --progress=plain --frontend dockerfile.v0 --local "context=$release" --local "dockerfile=$recipe" \
        --secret id=github_key,env=JOURNAL_GITHUB_KEY "$@" ${CGROUP:+--opt "cgroup-parent=$CGROUP"} --output "type=docker,name=$image,dest=$WORK/$name.tar"
    hand_over_image "$WORK/$name.tar" "$image"
    rm -f -- "$WORK/$name.tar"
}

# Whether k3s has this image with all of its content.
holds_image() {
    [ -n "$(k3s ctr images check -q "name==$1" 2> /dev/null)" ]
}

# Gives the image to k3s and has it kept, again when that fails: k3s restarts when the machine upgrades it.
hand_over_image() {
    local tries=1
    until nice -n 19 k3s ctr images import "$1" && protect_image "$2"; do
        [ "$tries" -lt 3 ] || return 1
        tries=$((tries + 1))
        wait_for_k3s || return 1
    done
}

# Waits until k3s takes images, for two minutes at most.
wait_for_k3s() {
    local waited=0
    until k3s ctr version > /dev/null 2>&1; do
        [ "$waited" -lt 120 ] || return 1
        waited=$((waited + 1))
        sleep 1
    done
}

# Marks the image as one to keep: a clean-up of unused images, by Kubernetes or by the machine, would take it away before
# the first pod uses it, and no registry has it.
protect_image() {
    k3s ctr images label "$1" io.cri-containerd.pinned=pinned > /dev/null
}

run_buildctl() {
    JOURNAL_GITHUB_KEY=$JOURNAL_GITHUB_KEY buildctl --addr "unix://$WORK/buildkit.sock" "$@"
}

stop_builder() {
    if [ -n "$BUILDER" ]; then
        kill "$BUILDER" 2> /dev/null || :
        wait "$BUILDER" 2> /dev/null || :
    fi
    rm -rf -- "$WORK"
}

stop() {
    printf '%s\n' "$1" >&2
    exit 1
}

main "$@"
