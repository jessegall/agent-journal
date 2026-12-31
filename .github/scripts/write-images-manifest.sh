#!/bin/sh
# Writes the list of a release of the images from what both builds pushed; refused unless every image of both
# processor types is there, built from the same files:
#   write-images-manifest.sh <version> <commit> <amd64 file> <arm64 file>
set -eu

main() {
    jq -e -s --arg version "$1" --arg commit "$2" '
        ["app", "artifact-viewer", "credentials", "hooks", "tunnel", "web"] as $names
        | def complete: (.images | keys) == $names
            and all(.images[]; type == "string" and test("^sha256:[0-9a-f]{64}$"))
            and (.inputs | type == "string" and test("^[0-9a-f]{64}$"));
        select(length == 2 and .[0].arch == "amd64" and .[1].arch == "arm64"
            and all(.[]; complete) and .[0].inputs == .[1].inputs)
        | . as $builds
        | {product: "journal-images", version: $version, commit: $commit, inputs: $builds[0].inputs,
            images: (reduce $names[] as $name ({};
                .[$name] = {amd64: $builds[0].images[$name], arm64: $builds[1].images[$name]}))}
    ' "$3" "$4" || {
        printf 'The builds do not make one whole release of the images.\n' >&2
        return 1
    }
}

main "$@"
