#!/bin/sh
# Holds the programs in a release's new images to the sources of that release: each one prints with --sources what it was
# built from, and rust/sources.sh prints what the release holds. Sourced by update.sh and scripts/machine.sh.

# Run in one container of an image, with the programs as its words: what each one prints, one a line. A program that does
# not know the flag, or is not there, prints nothing.
PROGRAM_SOURCES_QUESTION='for program; do
    says=$(timeout 10 "$program" --sources 2> /dev/null) && printf "%s %s\n" "$program" "$says"
done
:'

# Each program in the image of a service, as its crate and where the image has it: list_image_programs <service>
list_image_programs() {
    case $1 in
        hooks) echo hooks=hooks file-edits=file-edits connections=connections files=/usr/local/lib/journal-files ;;
        artifact-viewer) echo artifact-viewer=artifact-viewer ;;
        message-center) echo message-center=message-center ;;
    esac
}

# Returns 1 when a program of the image was built from other sources than the release holds, and names it in
# OTHER_PROGRAM; 2 when nobody could ask. A release without rust/sources.sh compares nothing:
#   check_program_sources <release> <service> <image> <function that runs code in an image>
check_program_sources() {
    local release=$1 image=$3 runner=$4 programs pair words= answers path says expected
    [ -f "$release/rust/sources.sh" ] || return 0
    programs=$(list_image_programs "$2")
    [ -n "$programs" ] || return 0
    for pair in $programs; do
        words="$words ${pair#*=}"
    done
    # The programs are words of their own.
    # shellcheck disable=SC2086
    answers=$("$runner" "$image" "$PROGRAM_SOURCES_QUESTION" $words < /dev/null) || return 2
    while read -r path says; do
        # Only a whole digest is an answer: a program without the flag prints something else, or nothing.
        case $says in *[!0-9a-f]*) continue ;; esac
        [ "${#says}" -eq 64 ] || continue
        for pair in $programs; do
            [ "${pair#*=}" = "$path" ] || continue
            expected=$(sh "$release/rust/sources.sh" "${pair%%=*}" < /dev/null) || return 2
            [ "$says" = "$expected" ] || { OTHER_PROGRAM=${path##*/} && return 1; }
        done
    done << ANSWERS
$answers
ANSWERS
}

# Runs the code in one container of the image of Docker, which reaches no network:
#   run_in_docker_image <image> <code> <words...>
run_in_docker_image() {
    local image=$1 code=$2
    shift 2
    docker run --rm --log-driver none --label "$(print_installation_label)" --network none --entrypoint sh "$image" \
        -c "$code" sh "$@"
}
