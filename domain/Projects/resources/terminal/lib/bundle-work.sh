# Exchanges bundles beside the terminal whose run is authorized to take them from or return them to its folder.

# Asks whether there is a bundle to pack or to take. Mostly there is none, and then nothing else is started. With one it
# asks again behind the lock, as an earlier round may have done it meanwhile:
#   exchange_branch_bundles <origin> <chat folder> <project folder>
exchange_branch_bundles() (
    local origin=$1 work="$2/bundles" root=$3 answer
    answer=$(send_signed "$JOURNAL_TOKEN" --fail --max-time 10 "$origin/projects/bundles/work") || return 1
    case "$answer" in *'"pack":{'* | *'"receive":{'*) ;; *) return 0 ;; esac
    mkdir -p "$work" || return 1
    mkdir "$work/lock" 2> /dev/null || return 0
    trap 'rmdir "$work/lock"' 0
    answer="$work/assigned.json"
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --output "$answer" "$origin/projects/bundles/work" || return 1

    if HOME=/dev/null jq -e '.pack | objects' "$answer" > "$work/pack.json"; then
        pack_for_machine "$origin" "$root" "$work" || :
    fi
    if HOME=/dev/null jq -e '.receive | objects' "$answer" > "$work/receive.json"; then
        receive_from_machine "$origin" "$root" "$work" || :
    fi
)

pack_for_machine() {
    local origin=$1 root=$2 work=$3 request="$3/pack.json" id address branch commit known selected folder bundle
    id=$(bundle_id "$(HOME=/dev/null jq -r '.id' "$request")") || return 1
    address=$(bundle_address "$origin" "$(HOME=/dev/null jq -r '.projectId' "$request")" "$id") || return 1
    if HOME=/dev/null jq -e '(.privatePaths // []) | length > 0' "$request" > /dev/null; then
        pack_private_for_machine "$request" "$root" "$work/$id" "$address"
        return $?
    fi
    branch=$(HOME=/dev/null jq -er '.branch | strings' "$request") || return 1
    commit=$(HOME=/dev/null jq -r '.requestedCommit // ""' "$request") || return 1
    known=$(HOME=/dev/null jq -r '.knownCommit // ""' "$request") || return 1
    if ! selected=$(bundle_git -C "$root" rev-parse --verify --end-of-options "${commit:-HEAD}^{commit}"); then
        refuse_bundle "$address"
        return 1
    fi
    if [ "$known" = "$selected" ]; then
        send_signed "$JOURNAL_TOKEN" --fail --max-time 20 --data-urlencode "reuse=$selected" --output /dev/null "$address/finish"
        return $?
    fi
    folder="$work/$id"
    bundle="$folder/history.bundle"
    mkdir -p "$folder" || return 1
    if [ ! -f "$bundle" ] && ! pack_branch_bundle "$root" "$selected" "$branch" "$bundle" \
        "$(cat "$JOURNAL_BUNDLE/private-files")" "$known" > /dev/null; then
        refuse_bundle "$address"
        return 1
    fi
    upload_bundle "$JOURNAL_TOKEN" "$address" "$bundle"
}

pack_private_for_machine() {
    local request=$1 root=$2 folder=$3 address=$4 paths bundle="$3/private.bundle"
    . "$JOURNAL_BUNDLE/lib/private-bundle.sh"
    paths=$(HOME=/dev/null jq -er '.privatePaths | join("\n")' "$request") || return 1
    mkdir -p "$folder" || return 1
    if [ ! -f "$bundle" ] && ! pack_private_files "$root" "$paths" "$bundle"; then
        refuse_bundle "$address"
        return 1
    fi
    upload_bundle "$JOURNAL_TOKEN" "$address" "$bundle" && rm -f -- "$bundle"
}

refuse_bundle() {
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --data refused=1 --output /dev/null "$1/finish"
}

receive_from_machine() {
    local origin=$1 root=$2 work=$3 request="$3/receive.json" id address branch size digest commit bundle received
    id=$(bundle_id "$(HOME=/dev/null jq -r '.id' "$request")") || return 1
    address=$(bundle_address "$origin" "$(HOME=/dev/null jq -r '.projectId' "$request")" "$id") || return 1
    branch=$(HOME=/dev/null jq -er '.branch | strings' "$request") || return 1
    size=$(HOME=/dev/null jq -er '.manifest.bytes | numbers' "$request") || return 1
    digest=$(HOME=/dev/null jq -er '.manifest.digest | strings' "$request") || return 1
    commit=$(HOME=/dev/null jq -er '.commit | strings' "$request") || return 1
    bundle=$(download_bundle "$JOURNAL_TOKEN" "$address" "$work/$id" "$size" "$digest") || return 1
    received=$(accept_branch_bundle "$bundle" "$branch" "$root" "$(cat "$JOURNAL_BUNDLE/private-files")") || return 1
    [ "$received" = "$commit" ] || return 1
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --data-urlencode "commit=$received" --output /dev/null "$address/published"
}
