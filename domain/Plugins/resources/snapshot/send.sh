# Sends the files a check reads from the folder a project is linked to on this computer. It follows the lines that set
# CHECK_PATH, PROCESS, KEY, FOLDER, PRIVATE_FILES and CAPTURE, the text of capture.sh. Nothing is written in the folder:
# the copy is made in a temporary folder that is removed whatever happens. A folder that cannot be read is reported so,
# as the check then ends with that reason.
set -eu
umask 077

send_folder() {
    local origin
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE")
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/journal-check.XXXXXX")
    trap 'rm -rf -- "$WORK"' EXIT
    trap 'exit 1' HUP INT TERM
    mkdir "$WORK/files"
    capture > "$WORK/report" 2> /dev/null || printf 'result\tunavailable\n' > "$WORK/report"
    # Without it, tar on a Mac adds a file of its own beside each one that has extended attributes.
    COPYFILE_DISABLE=1 tar -czf "$WORK/sent.tar.gz" -C "$WORK" report files
    post "$origin$CHECK_PATH" "$WORK/sent.tar.gz"
}

# Git writes nothing in the folder either, not even its index.
capture() {
    GIT_OPTIONAL_LOCKS=0 FOLDER=$FOLDER TARGET="$WORK/files" PRIVATE_FILES=$PRIVATE_FILES TMPDIR=$WORK sh -c "$CAPTURE"
}

# The key reaches curl on its standard input; the file is read as it is sent.
post() {
    printf 'user = "%s:%s"\n' "$PROCESS" "$KEY" | curl -q --config - --silent --fail --max-time 240 \
        --connect-timeout 10 --max-redirs 0 --request POST --header 'Content-Type: application/octet-stream' \
        --header 'Accept: application/json' --header 'Expect:' --upload-file "$2" --output /dev/null "$1"
}

send_folder
