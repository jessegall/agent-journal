# The sign-ins that programs keep on this machine, so the journal can offer to take one over: whose it is and at which
# server, never a key. Only the updater reads them:
#   . scripts/lib/found-sign-ins.sh

# Writes one tab-separated line for each sign-in: the service, its number there, the user name and the server. Fails when
# nothing changed: write_found_sign_ins <folder> <updates>
write_found_sign_ins() {
    local folder=$1 updates=$2 script
    for script in "$folder"/domain/*/resources/sign-ins/lib/*.sh; do
        [ ! -r "$script" ] || list_service "$folder" "$script"
    done > "$updates/sign-ins.new"
    if [ "$(cat "$updates/sign-ins.new")" = "$(cat "$updates/sign-ins" 2> /dev/null)" ]; then
        rm -f -- "$updates/sign-ins.new"
        return 1
    fi
    mv -f "$updates/sign-ins.new" "$updates/sign-ins"
}

# The lines of one service, by the script about its program; one that fails gives none, and stops nothing.
list_service() {
    local folder=$1 script=$2 service line number=0
    service=$(basename "$script" .sh)
    list_with_script "$folder" "$script" | while IFS= read -r line; do
        number=$((number + 1))
        printf '%s\t%s\t%s\n' "$service" "$number" "$line"
    done
}

# Runs in a shell of its own, so the functions of one script never reach the next.
list_with_script() {
    local home
    home=$(print_home)
    # shellcheck disable=SC1090,SC1091
    (
        local HOME="$home"
        . "$1/resources/sign-ins/lib/config-folder.sh"
        . "$2"
        list_sign_ins 2> /dev/null
    ) || :
}

# The home folder of whoever runs the updater; a service that runs as root is not told it.
print_home() {
    if [ -n "${HOME:-}" ]; then
        printf '%s\n' "$HOME"
        return
    fi
    getent passwd "$(id -u)" | cut -d: -f6
}
