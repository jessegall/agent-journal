write_project_commands() {
    mkdir -p "$1" && cp "$JOURNAL_BUNDLE"/commands/*.md "$1/"
}
