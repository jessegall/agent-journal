# A link belongs to the project. Its key is staged until the journal confirms it.

sha256_text() {
    if command -v sha256sum >/dev/null 2>&1; then
        printf '%s' "$1" | sha256sum | cut -c1-64
    else
        printf '%s' "$1" | shasum -a 256 | cut -c1-64
    fi
}

server_name_of() {
    local address=$1 authority
    case "$address" in
        http://*|https://*) authority=${address#*://} ;;
        *) return 1 ;;
    esac
    authority=${authority%%/*}
    case "$authority" in
        ''|.*|*[!a-zA-Z0-9._:\[\]-]*) return 1 ;;
    esac
    printf '%s\n' "$authority"
}

is_project_launcher() {
    [ -f "$1" ] && [ ! -L "$1" ] && grep -q '^# Journal project launcher\.' "$1"
}

# Another journal command that already runs the nearest project's .journal/journal script, such as agent-journal's.
runs_project_scripts() {
    [ -f "$1" ] && [ -x "$1" ] && grep -q '/\.journal/journal"' "$1"
}

find_launcher_path() {
    local directory target remaining=$PATH
    while [ -n "$remaining" ]; do
        directory=${remaining%%:*}
        case "$remaining" in
            *:*) remaining=${remaining#*:} ;;
            *) remaining= ;;
        esac
        case "$directory" in
            /*) ;;
            *) continue ;;
        esac
        target="$directory/journal"
        [ "$target" != "$HOME/.agent-journal/stub/journal" ] || continue
        if [ -e "$target" ] || [ -L "$target" ]; then
            if is_project_launcher "$target" || runs_project_scripts "$target"; then
                printf '%s\n' "$target"
                return
            fi
            return 1
        fi
        if [ "$directory" = "$HOME/.local/bin" ] && [ ! -e "$directory" ]; then
            (umask 077 && mkdir -p "$directory") || continue
        fi
        case "$directory" in
            "$HOME/.local/bin"|/opt/homebrew/bin|/usr/local/bin)
                if [ -d "$directory" ] && [ -w "$directory" ]; then
                    printf '%s\n' "$target"
                    return
                fi
                ;;
        esac
    done
    return 1
}

ignore_project_journal() {
    local project=$1 prefix exclude line tracked
    if ! git -C "$project" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
        return 0
    fi
    prefix=$(git -C "$project" rev-parse --show-prefix) || return 1
    exclude=$(git -C "$project" rev-parse --path-format=absolute --git-path info/exclude) || return 1
    line="/${prefix}.journal/"
    tracked=$(git -C "$project" ls-files -- .journal/journal ".journal/$server_name") || return 1
    [ -z "$tracked" ] || return 1
    mkdir -p "$(dirname "$exclude")" || return 1
    grep -Fqx "$line" "$exclude" 2>/dev/null || printf '\n%s\n' "$line" >> "$exclude"
}

make_server_folder() {
    local address=$1 folder=$2
    [ ! -L "$project_journal" ] && [ ! -L "$folder" ] || return 1
    (umask 077 && mkdir -p "$folder") || return 1
    [ ! -L "$folder/origin" ] && [ ! -L "$folder/key" ] || return 1
    [ ! -f "$folder/origin" ] || [ "$(cat "$folder/origin")" = "$address" ]
}

copy_private() (
    local from=$1 to=$2 staged
    umask 077
    staged=$(mktemp "$to.XXXXXXXX") || return 1
    trap 'rm -f -- "$staged"' EXIT
    cat "$from" > "$staged" && mv -f "$staged" "$to"
)

home_link_of() {
    local address=$1 path=$2
    printf '%s/.agent-journal/journals/%s/folders/%s\n' "$HOME" "$(sha256_text "$address")" "$(sha256_text "$path")"
}

check_folder_key() {
    local key
    key=$(cat "$1") || return 1
    [ "${#key}" -eq 64 ] || return 22
    case "$key" in *[!0-9a-f]*) return 22 ;; esac
    printf 'Authorization: Bearer %s\n' "$key" |
        curl --disable --silent --fail --header @- --max-time 8 "$origin/terminal/bundle" >/dev/null
}

stage_folder_key() {
    local path=$1 server_folder=$2 home_link candidate staged_key status=0
    ignore_project_journal "$path" && make_server_folder "$origin" "$server_folder" || return 1
    staged_key=$(umask 077 && mktemp "$server_folder/.key.pending.XXXXXXXX") || return 1

    home_link=$(home_link_of "$origin" "$path")
    candidate="$server_folder/key"
    [ -r "$candidate" ] || candidate="$home_link/key"
    if [ -r "$candidate" ]; then
        check_folder_key "$candidate" || status=$?
        case "$status" in
            0) cat "$candidate" > "$staged_key" && printf '%s\n' "$staged_key"; return ;;
            22) ;;
            *) rm -f -- "$staged_key"; return 1 ;;
        esac
    fi

    od -An -N32 -tx1 /dev/urandom | tr -d ' \n' > "$staged_key" && printf '%s\n' "$staged_key"
}

write_server_link() (
    local address=$1 folder=$2 key=$3 key_source=$4
    umask 077
    printf '%s\n' "$address" > "$folder/origin" || return 1
    chmod 600 "$folder/origin" || return 1
    copy_private "$key" "$folder/key" || return 1
    if [ -f "$key_source/folder.json" ] && [ ! -L "$folder/folder.json" ]; then
        copy_private "$key_source/folder.json" "$folder/folder.json" || return 1
    fi
)

migrate_other_servers() {
    local path=$1 digest home_link address name folder
    digest=$(sha256_text "$path")
    for home_link in "$HOME"/.agent-journal/journals/*/folders/"$digest"; do
        [ -f "$home_link/key" ] && [ -f "${home_link%/folders/*}/origin" ] || continue
        address=$(cat "${home_link%/folders/*}/origin") || return 1
        name=$(server_name_of "$address") || continue
        folder="$project_journal/$name"
        if [ "$folder" != "$server_folder" ]; then
            make_server_folder "$address" "$folder" || continue
            if [ ! -f "$folder/key" ]; then
                write_server_link "$address" "$folder" "$home_link/key" "$home_link" || return 1
            fi
            cmp -s "$home_link/key" "$folder/key" || continue
        fi
        rm -f -- "$home_link/key" "$home_link/folder.json" || return 1
    done
}
