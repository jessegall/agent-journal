# Exchanges 4 MiB parts over the journal connection, keeping each verified part between attempts.

BUNDLE_PART_SIZE=4194304

# Only generated record ids appear in a bundle's URL.
bundle_id() {
    printf '%s' "$1" | HOME=/dev/null jq -Rer 'select(test("^[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}$"))'
}

bundle_address() {
    local project bundle
    project=$(bundle_id "$2") && bundle=$(bundle_id "$3") || return 1
    printf '%s/projects/bundles/%s/%s\n' "$1" "$project" "$bundle"
}

# Sends all the parts; the journal keeps the accepted ones when a later part could not be sent.
upload_bundle() (
    local token=$1 address=$2 bundle=$3 work size digest receipt part=0 bytes
    size=$(wc -c < "$bundle" | tr -d ' ') || return 1
    digest=$(sha256_of < "$bundle") || return 1
    receipt="$bundle.uploaded-$digest"
    if [ -f "$receipt" ]; then
        IFS= read -r part < "$receipt" || part=0
        case "$part" in '' | 0[0-9]* | *[!0-9]*) part=0 ;; esac
    fi
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-bundle-send.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    while [ "$((part * BUNDLE_PART_SIZE))" -lt "$size" ]; do
        dd if="$bundle" of="$work/part" bs="$BUNDLE_PART_SIZE" skip="$part" count=1 2> /dev/null || return 1
        bytes=$(sha256_of < "$work/part") || return 1
        send_signed "$token" --fail --max-time 40 --retry 2 --retry-delay 1 \
            --header 'Content-Type: application/octet-stream' --header "X-Journal-Size: $size" \
            --header "X-Journal-Bundle-Sha256: $digest" --header "X-Journal-Sha256: $bytes" \
            --data-binary "@$work/part" --output /dev/null "$address/parts/$part" || return 1
        part=$((part + 1))
        printf '%s\n' "$part" > "$receipt.next" && mv -f "$receipt.next" "$receipt" || return 1
    done
    send_signed "$token" --fail --max-time 20 --request POST --output /dev/null "$address/finish"
)

# Reuses the parts already checked against a digest returned by the journal, then checks the complete file.
download_bundle() (
    local token=$1 address=$2 folder=$3 size=$4 digest=$5 part=0 parts
    [ "${#digest}" -eq 64 ] || return 1
    case "$digest" in *[!0-9a-f]*) return 1 ;; esac
    case "$size" in '' | 0 | *[!0-9]*) return 1 ;; esac
    parts="$folder/$digest"
    mkdir -p "$parts" || return 1
    if [ -f "$parts/history.bundle" ] && [ "$(sha256_of < "$parts/history.bundle")" = "$digest" ]; then
        printf '%s\n' "$parts/history.bundle"
        return 0
    fi

    while [ "$((part * BUNDLE_PART_SIZE))" -lt "$size" ]; do
        keep_bundle_part "$token" "$address/parts/$part" "$parts/part-$part" || return 1
        part=$((part + 1))
    done
    join_bundle_parts "$parts" "$part" "$digest" || return 1
    printf '%s\n' "$parts/history.bundle"
)

# The range is saved only after its digest agrees with the authenticated response.
keep_bundle_part() {
    local token=$1 address=$2 part=$3 digest
    if [ -f "$part" ] && [ "$(cat "$part.sha256" 2> /dev/null)" = "$(sha256_of < "$part")" ]; then
        return 0
    fi

    send_signed "$token" --fail --max-time 40 --max-filesize "$BUNDLE_PART_SIZE" \
        --dump-header "$part.headers" --output "$part.receiving" "$address" || return 1
    digest=$(tr -d '\r' < "$part.headers" | sed -n 's/^[Xx]-[Jj]ournal-[Ss]ha256: *//p' | tail -n 1)
    [ "${#digest}" -eq 64 ] && [ "$(sha256_of < "$part.receiving")" = "$digest" ] || return 1
    printf '%s\n' "$digest" > "$part.sha256" && mv -f "$part.receiving" "$part"
}

join_bundle_parts() {
    local parts=$1 count=$2 digest=$3 index=0 combined="$1/assembled"
    : > "$combined" || return 1
    while [ "$index" -lt "$count" ]; do
        cat "$parts/part-$index" >> "$combined" || return 1
        index=$((index + 1))
    done
    [ "$(sha256_of < "$combined")" = "$digest" ] || return 1
    mv -f "$combined" "$parts/history.bundle"
}
