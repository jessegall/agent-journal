# The command the journal gives a terminal to start the subagents that wait for it. It runs them with the journal
# command of the version the journal runs, or else with the one of this terminal, so subagents never start with the
# files of another journal. A terminal from before an update, which cannot start them itself, uses the newest one that
# can.
bundle=
for candidate in "$HOME/.local/share/journal/${JOURNAL_RUNS_COMMIT:-unknown}" "${JOURNAL_BUNDLE:-}"; do
    if [ -z "$bundle" ] && grep -qs start_waiting_subagents "$candidate/lib/headless.sh"; then
        bundle=$candidate
    fi
done
if [ -z "$bundle" ]; then
    newest=$(grep -ls start_waiting_subagents "$HOME"/.local/share/journal/*/lib/headless.sh | tr '\n' '\0' |
        xargs -0 ls -t 2> /dev/null | head -n 1)
    bundle=${newest%/lib/headless.sh}
fi
if [ -n "$bundle" ]; then
    JOURNAL_BUNDLE=$bundle
    export JOURNAL_BUNDLE
    exec env JOURNAL_TEXTS= sh "$JOURNAL_BUNDLE/launcher.sh" subagents
fi
printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --request POST \
    --data unable=1 "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/hooks/journal/terminal-subagents"
