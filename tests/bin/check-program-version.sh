#!/bin/sh
# Checks the machine release inputs against the published tags.
set -eu

program_tree() {
    cargo tree --locked --manifest-path "$1/rust/Cargo.toml" --package machine \
        --edges normal,build --target all --prefix none --charset ascii --format '{p} {f}' --color never
}

# The local crate folders Cargo found, relative to the journal checkout.
program_crates() {
    local path
    sed -n 's/^[^ ]* v[^ ]* (\(\/[^)]*\)).*/\1/p' | LC_ALL=C sort -u | while IFS= read -r path; do
        case "$path" in
            "$1"/*) printf '%s\n' "${path#"$1"/}" ;;
        esac
    done
}

check_libraries() {
    local line entry version
    # Cargo.lock puts each package name and version on successive lines.
    while IFS= read -r line; do
        case "$line" in
            'name = "sigstore-'*)
                IFS= read -r entry
                version=${entry#'version = "'}
                version=${version%'"'}
                if ! jq -en --arg version "$version" '
                    ($version | capture("^(?<major>[0-9]+)\\.(?<minor>[0-9]+)\\.(?<patch>[0-9]+)(\\+[0-9A-Za-z.-]+)?$"))
                    | [.major, .minor, .patch] | map(tonumber) | . >= [0,18,0]
                ' >/dev/null; then
                    printf 'Sigstore packages must be at least 0.18.0: %s (%s)\n' "$line" "$version" >&2
                    return 1
                fi
                ;;
        esac
    done < rust/Cargo.lock
}

check_seal_calls() {
    if git grep -nE 'skip_tlog_unsafe|skip_certificate_chain|skip_sct|any_identity|UnsafeCachedRoot' -- 'rust/*.rs'; then
        printf 'The program requires all Sigstore verification checks.\n' >&2
        return 1
    fi

    if git grep -nw TrustedRoot -- 'rust/*.rs' ':!rust/seal/src/trust.rs'; then
        printf 'The trusted root must come from verified TUF metadata.\n' >&2
        return 1
    fi
}

compare_tag() {
    local tag=$1 root=$2 current previous crates crate work
    current=$(program_tree "$root")
    crates=$(printf '%s\n' "$current" | program_crates "$root")
    if [ -z "$crates" ]; then
        printf 'Cargo did not report any local crates for the machine program.\n' >&2
        return 1
    fi

    set -- resources/machines
    while IFS= read -r crate; do
        [ -n "$crate" ] || continue
        set -- "$@" ":(literal)$crate" ":(exclude,literal)$crate/tests" \
            ":(exclude,literal)$crate/examples" ":(exclude,literal)$crate/benches"
    done <<EOF
$crates
EOF
    if ! git diff --quiet "$tag" HEAD -- "$@"; then
        printf 'The machine program changed after %s. Raise the program version.\n' "$tag" >&2
        return 1
    fi
    if git diff --quiet "$tag" HEAD -- rust/Cargo.lock rust/Cargo.toml; then
        return
    fi

    # Cargo reports absolute paths for workspace members. The tag is checked from a temporary worktree.
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-program-tag.XXXXXXXX")
    trap 'git worktree remove --force "$work"; rmdir "$work" 2>/dev/null || true' EXIT
    git worktree add --quiet --detach "$work" "$tag"
    previous=$(program_tree "$work")
    git worktree remove --force "$work"
    trap - EXIT

    if [ "$(printf '%s\n' "$current" | sed 's@ (/[^)]*)@@g')" != \
         "$(printf '%s\n' "$previous" | sed 's@ (/[^)]*)@@g')" ]; then
        printf 'The machine dependency tree changed. Raise the program version.\n' >&2
        return 1
    fi
}

main() {
    local root version tag latest
    root=$(git rev-parse --show-toplevel)
    cd "$root"

    version=$(jq -er '
        def parts: select(test("^(0|[1-9][0-9]*)\\.(0|[1-9][0-9]*)\\.(0|[1-9][0-9]*)$"))
            | split(".") | map(tonumber | select(. <= 4294967295)) | select(length == 3);
        select(keys == ["lowest","protocol","version"])
        | select((.protocol | type == "number" and . == floor and . > 0 and . <= 4294967295))
        | select((.lowest | parts) <= (.version | parts))
        | .version
    ' resources/machines/program.json)
    tag="program-$version"
    check_libraries
    check_seal_calls

    if git show-ref --verify --quiet "refs/tags/$tag"; then
        compare_tag "$tag" "$root"
        return
    fi

    latest=$(git for-each-ref --sort=-version:refname --count=1 --format='%(refname:strip=2)' 'refs/tags/program-*')
    if [ -n "$latest" ] && ! jq -en --arg version "$version" --arg latest "${latest#program-}" '
        def parts: split(".") | map(tonumber);
        ($version | parts) > ($latest | parts)
    ' >/dev/null; then
        printf 'The program version must be higher than %s.\n' "$latest" >&2
        return 1
    fi
}

main "$@"
