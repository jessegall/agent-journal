#!/bin/sh
# Takes the journal's images from the registry instead of building them, when the release names the digest of each one
# made from its own files. Sourced after settings.sh and image-inputs.sh, with the release's folder as the current one.

PINNED_IMAGES=installer/images.json

# The longest one image may take to download before the images are built instead.
PULL_SECONDS=${JOURNAL_PULL_SECONDS:-900}

# Downloads the image of each service and gives it its local name; fails when they have to be built, and says so when a
# release names images that could not be used: pull_release_images <service>=<name>...
pull_release_images() {
    [ -f "$PINNED_IMAGES" ] || return 1
    if pull_pinned_images "$@"; then
        return 0
    fi
    print_text images.building_instead >&2
    return 1
}

# Each service with the name Compose gives its image in the project: name_project_images <project> <service>...
name_project_images() {
    local project=$1 service
    shift
    for service in "$@"; do
        printf '%s=%s-%s\n' "$service" "$project" "$service"
    done
}

# Every image is downloaded before any gets its local name, so a failed download leaves no name on a half of them.
pull_pinned_images() {
    local arch pair reference references=''
    can_use_pinned_images || return 1
    arch=$(print_processor_type) || return 1
    for pair in "$@"; do
        reference=$(print_pinned_image "${pair%%=*}" "$arch") || return 1
        run_within "$PULL_SECONDS" docker pull "$reference" >&2 || return 1
        references="$references $pair=$reference"
    done
    for reference in $references; do
        pair=${reference%=*}
        name_pulled_image "${pair%%=*}" "${pair#*=}" "${reference##*=}" || return 1
    done
}

# Only images made from these very files, for page files that reach the live updates under the key every new journal has.
can_use_pinned_images() {
    local inputs
    [ "$(read_setting VITE_REVERB_APP_KEY)" = "$PUBLIC_WEBSOCKET_KEY" ] || return 1
    inputs=$(print_image_inputs_digest .) && [ -n "$inputs" ] &&
        [ "$(HOME=/dev/null jq -r '.inputs // ""' "$PINNED_IMAGES" 2> /dev/null)" = "$inputs" ]
}

print_processor_type() {
    case $(docker info --format '{{.Architecture}}' 2> /dev/null) in
        x86_64 | amd64) echo amd64 ;;
        aarch64 | arm64) echo arm64 ;;
        *) return 1 ;;
    esac
}

# The image of the service by its digest, never by a tag; fails unless the release names a whole digest for it.
print_pinned_image() {
    local digest
    digest=$(HOME=/dev/null jq -er --arg service "$1" --arg arch "$2" '
        .images[$service][$arch] | select(type == "string" and test("^sha256:[0-9a-f]{64}$"))
    ' "$PINNED_IMAGES") || return 1
    printf 'ghcr.io/jessegall/agent-journal-%s@%s\n' "$1" "$digest"
}

# The tunnel's image is published without ngrok, which is added here; when that fails it is used without:
# name_pulled_image <service> <name> <image>
name_pulled_image() {
    if [ "$1" = tunnel ]; then
        ! docker build --file .docker/app/Dockerfile --target tunnel-with-ngrok --build-arg "TUNNEL_BASE=$3" \
            --label "$(print_installation_label)" --tag "$2" . >&2 || return 0
        print_text images.without_ngrok >&2
    fi
    docker tag "$3" "$2"
}
