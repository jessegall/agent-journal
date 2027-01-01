# Keeps the flags a chat was started with in its own folder on this machine: one can hold a path or a key, so the journal
# never gets them. The file of a driver lists them: SWITCH_FLAGS without a value, VALUE_FLAGS with one, LIST_FLAGS with
# every word up to the next flag, and ONCE_FLAGS and OWN_SETTINGS (`key=value`) for those never kept.

# The file of the flags of one driver: print_flags_file <chat folder> <driver>
print_flags_file() {
    printf '%s/flags-%s.json\n' "$1" "$2"
}

# Brings the flags of every driver along from the last run of the chat: copy_flags <chat folder> <run>
copy_flags() (
    case "$2" in '' | *[!0-9A-Za-z]*) exit 0 ;; esac
    umask 077
    for file in "$(print_chats_folder)/$2"/flags-*.json; do
        [ ! -f "$file" ] || cp "$file" "$1/" || exit 1
    done
)

# Keeps the flags among the words, in the place of those kept before: keep_flags <chat folder> <driver> <words...>
keep_flags() (
    umask 077
    file=$(print_flags_file "$1" "$2")
    shift 2
    print_kept_flags "$@" > "$file.new" && mv -f "$file.new" "$file"
)

# The flags a chat keeps, as a JSON list, without a message or any other loose word. A word after a flag the driver's
# file does not name can be its value or the message, so such a flag is left out: print_kept_flags <words...>
print_kept_flags() {
    HOME=/dev/null jq -nc --arg switch "${SWITCH_FLAGS:-}" --arg value "${VALUE_FLAGS:-}" --arg list "${LIST_FLAGS:-}" \
        --arg once "${ONCE_FLAGS:-}" --arg own "${OWN_SETTINGS:-}" '
        def is_flag: startswith("-") and . != "-";
        def is_in($names): . as $word | $names | split(" ") | index($word) != null;
        $ARGS.positional as $words
        | ($words | index("--") // length) as $until
        | {at: 0, kept: []}
        | until(.at >= $until;
            .at as $at
            | $words[$at] as $word
            | ([range($at + 1; $until) | select($words[.] | is_flag)][0] // $until) as $next
            | if ($word | is_flag | not) or ($word | sub("=.*"; ""; "m") | is_in($once)) then .at = $next
              elif $word | is_in($list) then .kept += $words[$at:$next] | .at = $next
              elif $word | is_in($value) then
                  ($words[$at:$at + 2]) as $pair
                  | if ($pair | length) < 2 or ($pair[1] | sub("=.*"; ""; "m") | is_in($own)) then .
                    else .kept += $pair end
                  | .at = $at + 2
              elif $next == $at + 1 or ($word | contains("=") or is_in($switch)) then .kept += [$word] | .at = $next
              else .at = $next end)
        | .kept
    ' --args -- "$@"
}

# The kept flags of the driver as words for the shell to read back; nothing when none are kept:
# print_flag_words <chat folder> <driver>
print_flag_words() {
    local file
    file=$(print_flags_file "$1" "$2")
    [ ! -s "$file" ] || HOME=/dev/null jq -r 'map(select(type == "string")) | @sh' "$file" 2> /dev/null
}

# Puts the flags of the chat among the words the driver starts with, in WITH_FLAGS for the shell to read back: those
# given now are kept, and without any the kept ones come behind the words, as some take every word after them, or before
# `--`: take_flags <chat folder> <driver> <words...>
take_flags() {
    local folder=$1 driver=$2 kept
    shift 2
    WITH_FLAGS=$(quote_words "$@")
    if [ "$(print_kept_flags "$@")" != '[]' ]; then
        keep_flags "$folder" "$driver" "$@"
        return
    fi
    kept=$(print_flag_words "$folder" "$driver")
    [ -n "$kept" ] || return 0
    eval "show_kept_flags $kept"
    case " $WITH_FLAGS " in
        *" '--' "*) WITH_FLAGS="$kept $WITH_FLAGS" ;;
        *) WITH_FLAGS="$WITH_FLAGS $kept" ;;
    esac
}

# Whether the words hold a flag of the user's that may limit what the driver does: any but those never kept, those that
# only skip the permission questions, and a `-c` with a setting of its own: has_own_flags <words...>
has_own_flags() {
    HOME=/dev/null jq -ne --arg once "${ONCE_FLAGS:-}" --arg own "${OWN_SETTINGS:-}" \
        --arg skip '--dangerously-skip-permissions --dangerously-bypass-approvals-and-sandbox --yolo' '
        def is_in($names): . as $word | $names | split(" ") | index($word) != null;
        def name: sub("=.*"; ""; "m");
        $ARGS.positional as $words
        | ($words | index("--") // length) as $until
        | any(range($until); . as $at
            | $words[$at] as $word
            | ($word | startswith("-") and . != "-")
                and ($word | name | is_in($once) or is_in($skip) | not)
                and ((($word == "-c" or $word == "--config") and ($words[$at + 1] // "" | name | is_in($own))) | not))
    ' --args -- "$@" > /dev/null
}

# Notifies the journal that the run of this token starts with such flags, so it is never started without its terminal:
# report_own_flags
report_own_flags() {
    send_signed "$JOURNAL_TOKEN" --fail --max-time 20 --output /dev/null --request POST \
        "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/terminal/sessions/flags" || :
}

quote_words() {
    HOME=/dev/null jq -nr '$ARGS.positional | @sh' --args -- "$@"
}

# Whether the word is a setting such as `key=value`. After `-c` it is one of the driver; `-c` without any goes on with the
# newest chat: is_setting <word>
is_setting() {
    case "${1%%=*}" in
        "$1" | '' | *[!0-9A-Za-z._-]*) return 1 ;;
    esac
}

# Says on one line which kept flags the driver starts with; a value can be a key, so only the names stand there:
# show_kept_flags <words...>
show_kept_flags() {
    local names
    names=$(HOME=/dev/null jq -nr 'reduce ($ARGS.positional[] | select(startswith("-")) | sub("=.*"; ""; "m")) as $name ([];
        if index($name) then . else . + [$name] end) | join(" ")' --args -- "$@")
    [ -z "$names" ] || print_text launcher.kept_flags flags "$names" >&2
}
