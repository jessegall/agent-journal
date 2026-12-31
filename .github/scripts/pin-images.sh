#!/bin/sh
# Writes the digests of a released set of images into installer/images.json, once their seal holds. Run by whoever
# publishes, in a clean checkout of the commit that is to be released:
#   sh .github/scripts/pin-images.sh <version>
set -eu

REPOSITORY=jessegall/agent-journal

main() {
    local version=$1 work commit
    work=$(mktemp -d)
    # shellcheck disable=SC2064
    trap "rm -rf -- '$work'" EXIT
    gh release download "images-$version" --repo "$REPOSITORY" --dir "$work" \
        --pattern images.json --pattern seal.json
    commit=$(jq -er '.commit | select(test("^[0-9a-f]{40}$"))' "$work/images.json")
    verify_seal "$work" "$commit"
    require_same_build "$commit"
    mkdir "$work/release"
    git archive HEAD > "$work/release.tar"
    tar -xf "$work/release.tar" -C "$work/release"
    . "$work/release/scripts/lib/image-inputs.sh"
    write_pins "$work/images.json" "$version" "$(print_image_inputs_digest "$work/release")"
}

# The list has to be sealed by the workflow of the release branch, on a computer of GitHub, for the commit it names.
verify_seal() {
    gh attestation verify "$1/images.json" --bundle "$1/seal.json" --repo "$REPOSITORY" \
        --signer-workflow "$REPOSITORY/.github/workflows/images.yml" --source-ref refs/heads/version-6 \
        --source-digest "$2" --deny-self-hosted-runners > /dev/null
}

# Refused unless the commit the images were built at has the workflow and the scripts of this checkout.
require_same_build() {
    git diff --quiet "$1" HEAD -- .github/workflows/images.yml .github/scripts || {
        printf 'The images were built by other scripts than these, at %s.\n' "$1" >&2
        return 1
    }
}

# Refused for a list of another version, of images made from other files than these, or without a digest for every
# image and processor type: <list> <version> <inputs>
write_pins() {
    jq -e --arg version "$2" --arg inputs "$3" '
        select(.product == "journal-images" and .version == $version and .inputs == $inputs
            and (.images | keys) == ["app", "artifact-viewer", "credentials", "hooks", "tunnel", "web"]
            and all(.images[]; keys == ["amd64", "arm64"]
                and all(.[]; type == "string" and test("^sha256:[0-9a-f]{64}$"))))
        | {inputs, images}
    ' "$1" > "$1.pins" || {
        printf 'The list of the images %s does not fit these files.\n' "$2" >&2
        return 1
    }
    mv -f "$1.pins" installer/images.json
}

main "$@"
