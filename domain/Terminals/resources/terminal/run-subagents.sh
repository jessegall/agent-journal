# The command the journal gives a terminal to start the subagents that wait for it. It runs them with the newest journal
# command on this computer that can, so a terminal from before an update starts them as well.
newest=$(grep -ls start_waiting_subagents "$HOME"/.local/share/journal/*/lib/headless.sh | tr '\n' '\0' | xargs -0 ls -t 2> /dev/null | head -n 1)
if [ -n "$newest" ]; then
    JOURNAL_BUNDLE=${newest%/lib/headless.sh}
    export JOURNAL_BUNDLE
    exec env JOURNAL_TEXTS= sh "$JOURNAL_BUNDLE/launcher.sh" subagents
fi
printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --request POST \
    --data unable=1 "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/hooks/journal/terminal-subagents"
