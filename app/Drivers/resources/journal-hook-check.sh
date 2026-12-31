#!/bin/sh
# Runs the hook relay once on a sample while an agent image is built, with a curl that answers for the journal, and fails
# when the reply does not come through.
#   journal-hook-check
set -eu

main() {
    local folder code=0 printed sample='{"hook_event_name":"PreToolUse","tool_name":"Bash"}'
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal-check.XXXXXX")
    write_answering_curl "$folder/curl"
    printf 'http://journal.invalid\n' > "$folder/origin"
    printed=$(printf '%s' "$sample" |
        PATH="$folder:$PATH" JOURNAL_ORIGIN_FILE="$folder/origin" journal-hook claude PreToolUse) || code=$?
    rm -rf -- "$folder"
    [ "$code $printed" = '2 ran' ] || refuse "The hook relay does not run here: it ended with $code."
}

# A refusal with output, in an order the relay reads with jq and plays back.
write_answering_curl() {
    cat > "$1" <<'SH'
#!/bin/sh
cat > /dev/null
printf '{"exitCode":2,"stdout":"ran"}\n200'
SH
    chmod 0755 "$1"
}

refuse() {
    echo "$1" >&2
    exit 1
}

main "$@"
