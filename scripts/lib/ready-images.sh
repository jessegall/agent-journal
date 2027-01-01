#!/bin/sh
# Takes an image built from a commit's files in place of building it. Sourced after settings.sh, image-inputs.sh,
# rolling-release.sh, development-release.sh and texts.sh, with the journal's folder as the current one.

# Takes each image that is here, or that the machine of JOURNAL_BUILD_MACHINE builds; UNBUILT names the services left
# to build: take_ready_images <checkout> <service>...
take_ready_images() {
    local checkout=$1 mark definitions missing machine service image taken=
    shift
    UNBUILT="$*"
    mark=$(print_commit_mark "$checkout") || return 0
    missing=$(print_missing_images "$mark" "$@")
    machine=$(read_setting JOURNAL_BUILD_MACHINE)
    if [ -n "$missing" ] && [ -n "$machine" ]; then
        note_wait "$(print_text update.waits_other_machine services "$missing")"
        # The names of the services are words of their own.
        # shellcheck disable=SC2086
        sh "${JOURNAL_SCRIPTS_FOLDER:-scripts}/lib/build-elsewhere.sh" "$machine" "$checkout" $missing ||
            print_text images.other_machine_failed
    fi
    definitions=$(print_image_definitions "$checkout" "$@") || return 0
    UNBUILT=
    for service in "$@"; do
        image=$(printf '%s\n' "$definitions" | find_image "$service")
        if [ -n "$image" ] && docker image tag "$(name_ready_image "$service" "$mark")" "$image" 2> /dev/null; then
            taken="$taken $service"
        else
            UNBUILT="$UNBUILT $service"
        fi
    done
    UNBUILT=${UNBUILT# }
    [ -z "$taken" ] || print_text images.taken_ready names "${taken# }"
}

# The mark of the files of the commit the checkout is named after, read from a clean copy of it, as a checkout also
# holds files of its own; fails for any other folder: print_commit_mark <checkout>
print_commit_mark() (
    [ "$(git -C "$1" rev-parse HEAD 2> /dev/null)" = "${1##*/}" ] || return 1
    copy=$(mktemp -d "${TMPDIR:-/tmp}/journal-mark.XXXXXX") || return 1
    trap 'rm -rf -- "$copy"' 0
    umask 022
    mkdir "$copy/files" && git -C "$1" archive --format=tar HEAD > "$copy/commit.tar" &&
        tar -xf "$copy/commit.tar" -C "$copy/files" || return 1
    print_image_inputs_digest "$copy/files"
)

name_ready_image() {
    printf 'journal-ready/%s:%s\n' "$1" "$2"
}

# The services without an image of the mark here, on one line: print_missing_images <mark> <service>...
print_missing_images() {
    local mark=$1 service missing=
    shift
    for service in "$@"; do
        docker image inspect "$(name_ready_image "$service" "$mark")" > /dev/null 2>&1 || missing="$missing $service"
    done
    printf '%s\n' "${missing# }"
}

# A line for each service: its name, its image, its Dockerfile, its stage or a dash, then its build arguments, with tabs
# between: print_image_definitions <checkout> <service>...
print_image_definitions() {
    local checkout=$1
    shift
    candidate_compose "$checkout" config --format json | HOME=/dev/null jq -r '
        .services as $services | $ARGS.positional[] as $name | $services[$name] |
        [$name, .image, .build.dockerfile, .build.target // "-"]
        + [.build.args // {} | to_entries[] | select(.key != "BUILD_JOBS" and (.value // "") != "")
            | "\(.key)=\(.value)"]
        | join("\t")
    ' --args "$@"
}

# The image of the service among the definitions read from standard input.
find_image() {
    local name image
    while IFS='	' read -r name image _; do
        [ "$name" != "$1" ] || printf '%s\n' "$image"
    done
}
