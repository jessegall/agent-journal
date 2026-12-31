# Sends the files a check reads from FOLDER, which a project is linked to, by a temporary copy; it writes nothing there.
# The lines before it set CHECK_PATH, PROCESS, KEY, FOLDER, SETTINGS_FILE, PRIVATE_FILES, REACH with its range, and
# CAPTURE, the text of capture.sh. A folder that cannot be read is reported so.
set -eu
umask 077

main() {
    local origin
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE")
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/journal-check.XXXXXX")
    trap 'rm -rf -- "$WORK"' EXIT
    trap 'exit 1' HUP INT TERM
    mkdir "$WORK/files"
    capture 3>&1 > "$WORK/report" 2> /dev/null || printf 'result\tunavailable\n' > "$WORK/report"
    # Without it, tar on a Mac adds a file of its own beside each one that has extended attributes.
    COPYFILE_DISABLE=1 tar -czf "$WORK/sent.tar.gz" -C "$WORK" report files
    post "$origin$CHECK_PATH" "$WORK/sent.tar.gz"
}

# Git writes nothing in the folder either, not even its index.
capture() {
    env GIT_OPTIONAL_LOCKS=0 FOLDER="$FOLDER" TARGET="$WORK/files" SETTINGS_FILE="${SETTINGS_FILE:-}" \
        REACH="$REACH" MAIN_BRANCH="${MAIN_BRANCH:-}" SINCE="${SINCE:-}" \
        AGAINST="${AGAINST:-}" DIRTY="${DIRTY:-}" \
        PRIVATE_FILES="$PRIVATE_FILES" TMPDIR="$WORK" SAYS_SHARE=yes sh -c "$CAPTURE"
}

# The key reaches curl on its standard input; the file is read as it is sent.
post() {
    printf 'user = "%s:%s"\n' "$PROCESS" "$KEY" | curl -q --config - --silent --fail --max-time 240 \
        --connect-timeout 10 --max-redirs 0 --request POST --header 'Content-Type: application/octet-stream' \
        --header 'Accept: application/json' --header 'Expect:' --upload-file "$2" --output /dev/null "$1"
}

main "$@"
