# Read by a shell line of an agent that has one id for all of it, such as a loop, in JOURNAL_SEGMENT. It leaves the file by
# which the journal finds the command and puts the journal's docker first on the path, as journal-command-executor does.
# Any shell may read this, so it holds only what each of them can do.
{ [ ! -d "${JOURNAL_COMMANDS_FOLDER:-}" ] || true > "$JOURNAL_COMMANDS_FOLDER/$JOURNAL_SEGMENT"; } 2> /dev/null
if [ -x "${JOURNAL_BUNDLE:-/usr/local/share/journal}/programs/docker" ] && command -v docker > /dev/null 2>&1; then
    PATH="${JOURNAL_BUNDLE:-/usr/local/share/journal}/programs:$PATH"
fi
