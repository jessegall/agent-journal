# The sign-in of Codex in a chat folder: a link to the user's own file, so one that Codex renews is renewed for all. A file
# of its own there, as an older client made and a new sign-in in the chat makes, may be newer than the user's.

# The user's own file, behind any link; Codex in a chat has its home in the chat folder, whose link leads there.
print_own_sign_in() {
    local file target steps=0
    file=${CODEX_HOME:-$HOME/.codex}/auth.json
    while [ -L "$file" ]; do
        # Links that lead to each other lead nowhere.
        steps=$((steps + 1))
        [ "$steps" -le 40 ] || return 1
        target=$(readlink "$file") || return 1
        case "$target" in /*) file=$target ;; *) file=${file%/*}/$target ;; esac
    done
    case "$file" in "${JOURNAL_SERVER_FOLDER:-/nowhere}"/*) file=$HOME/.codex/auth.json ;; esac
    printf '%s\n' "$file"
}

# Whether the chat folder holds a sign-in of its own, which may be lost with it.
has_sign_in() {
    [ -f "$1/auth.json" ] && [ ! -L "$1/auth.json" ]
}

# Takes the sign-in out of the folder of a chat that is over. A newer one of the same account goes to the user first. It
# stays, and this fails, when there is none of the user to compare it with: release_sign_in <chat folder>
release_sign_in() {
    local own
    if has_sign_in "$1"; then
        own=$(print_own_sign_in) && HOME=/dev/null jq empty "$own" 2> /dev/null && [ -s "$own" ] || return 1
        ! is_newer_sign_in "$1/auth.json" "$own" || return_sign_in "$1/auth.json" "$own" || return 1
    fi
    rm -f -- "$1/auth.json"
}

# Whether the first file holds a later renewal than the second, of the same user in the same account. It does not when that
# user signed in anew since. The values stay in jq: nothing of them is printed or stands on a command line.
is_newer_sign_in() {
    HOME=/dev/null jq -en --slurpfile chat "$1" --slurpfile own "$2" '
        def claims: (.tokens.id_token | split(".")[1] | gsub("-"; "+") | gsub("_"; "/")
            | . + ("=" * ((4 - length % 4) % 4) // "") | @base64d | fromjson);
        def login: [.tokens.account_id, (claims | .["https://api.openai.com/auth"].chatgpt_user_id // .sub)];
        ($chat[0] | login) as $login
        | ($login | all(type == "string" and . != "")) and $login == ($own[0] | login)
            and $chat[0].last_refresh > $own[0].last_refresh
            and ($chat[0] | claims.auth_time // 0) >= ($own[0] | claims.auth_time // 0)
            and ($chat[0].tokens.refresh_token | type == "string" and . != "")' > /dev/null 2>&1
}

# Puts the file in the place of the user's own, whole and at once, unless that one was renewed meanwhile.
return_sign_in() {
    local new
    new=$(mktemp "${2%/*}/.auth-journal.XXXXXX") || return 1
    if cp "$1" "$new" && chmod 600 "$new" && is_newer_sign_in "$new" "$2" && mv -f "$new" "$2"; then
        return 0
    fi
    rm -f -- "$new"
    return 1
}
