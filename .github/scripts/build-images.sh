#!/bin/sh
# Builds and pushes the journal's images for one processor type, and writes what it pushed:
#   build-images.sh <release folder> <amd64|arm64> <version> <output file>
set -eu

# Each image with its Dockerfile and the stage of it; a dash for the last stage.
IMAGES='app .docker/app/Dockerfile app
credentials .docker/app/Dockerfile credentials
tunnel .docker/app/Dockerfile tunnel
web .docker/web/Dockerfile -
hooks .docker/hooks/Dockerfile -
artifact-viewer .docker/hooks/Dockerfile artifact-viewer'

main() {
    local release=$1 arch=$2 version=$3 output=$4 work inputs name file target
    . "$release/scripts/lib/image-inputs.sh"
    inputs=$(print_image_inputs_digest "$release")
    work=$(mktemp -d)
    while read -r name file target; do
        build_image "$release" "$name" "$file" "$target" "$version-$arch" "$work/$name.json"
    done << LIST
$IMAGES
LIST
    for name in app credentials tunnel web hooks artifact-viewer; do
        jq --arg name "$name" '{($name): ."containerimage.digest"}' "$work/$name.json"
    done | jq -s --arg arch "$arch" --arg inputs "$inputs" '{arch: $arch, inputs: $inputs, images: add}' > "$output"
    rm -rf -- "$work"
}

# The websocket key is the one every installation is given (scripts/lib/installation.sh).
build_image() {
    local release=$1 name=$2 file=$3 target=$4 tag=$5 metadata=$6
    [ "$target" != - ] || target=
    docker buildx build --file "$release/$file" ${target:+--target "$target"} \
        --build-arg VITE_REVERB_APP_KEY=journal6 --build-arg NGROK_PROGRAM=leave-out \
        --label "org.opencontainers.image.source=https://github.com/jessegall/agent-journal" --label journal.image=ready-made \
        --provenance=false --push --tag "ghcr.io/jessegall/agent-journal-$name:$tag" \
        --metadata-file "$metadata" "$release" < /dev/null
}

main "$@"
