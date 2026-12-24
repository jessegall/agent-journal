# Forgets the home of the Codex session an agent starts from. One in a chat folder is not the user's own.
case "${CODEX_HOME:-}" in "$JOURNAL_SERVER_FOLDER"/*) unset CODEX_HOME ;; esac
