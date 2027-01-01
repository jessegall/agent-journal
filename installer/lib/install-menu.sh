# Asks where the journal goes through the screens written ahead of time, and keeps the place, so running the line again
# goes on at the screen where it stopped with what was typed. Sourced by install.sh after the terminal's menu library.

# Welcomes the user, looks at what this machine has, and asks where the journal goes until that folder is free; Esc on
# the folder screen goes back to the checks. Prints the folder and the address chosen, as name=value lines.
install_menu_run() {
    local release=$1 folder=$2 address=$3 location status has_docker=no
    run_one_screen "$release/installer/menus/install.json" < /dev/tty > /dev/null 2> /dev/tty || quit_install
    find_cluster_without_docker
    [ -s "$INSTALL_WORK/cluster" ] || has_docker=yes
    [ "$has_docker" = no ] || offer_docker "$release" || quit_install
    while :; do
        [ "$has_docker" = no ] || inspect_machine "$release" "${address##*:}" || quit_install
        status=0
        choose_machine "$release" "$folder" "$address" || status=$?
        # There are no checks to go back to before the question where the journal goes.
        [ "$status" -ne 2 ] || [ "$has_docker" = yes ] || quit_install
        [ "$status" -eq 0 ] || continue
        if [ "$has_docker" = no ] && [ "$(HOME=/dev/null jq -r '.place' "$(print_location_file)")" != cluster ]; then
            offer_docker "$release" || continue
            has_docker=yes
            inspect_machine "$release" "${address##*:}" || quit_install
        fi
        location=$(choose_install_location "$release" "$folder" "$(HOME=/dev/null jq -r '.address' "$(print_location_file)")") && break
    done
    printf '%s\n' "$location"
}

# Looks for this machine's own k3s where Docker does not run: a journal that goes in there needs no Docker.
find_cluster_without_docker() {
    mkdir -p "$INSTALL_WORK"
    : > "$INSTALL_WORK/cluster"
    ! is_docker_running && command -v k3s > /dev/null 2>&1 || return 0
    find_cluster > "$INSTALL_WORK/cluster" || :
}

# The last screen says where the journal answers, what is left to do to reach it and where it is installed; O opens its
# setup page with the system's own opener. Keeps the choice about Docker's build cache, and clears the cache when chosen:
#   show_ready <release> <address of the setup> <how to reach it> <where it is installed> [the cluster it runs in]
show_ready() {
    local release=$1 values
    values="$(install_progress_file).ready"
    HOME=/dev/null jq -n --arg address "$2" --arg code "$(print_setup_code_line "$2")" --arg reach "$3" --arg place "$4" \
        '{setup_address: $address, setup_code: $code, reach: $reach, installed_in: $place}' > "$values"
    run_screen "$release/installer/menus/install-ready.json" "$values" || :
    HOME=/dev/null jq -r '.build_cache // "keep"' "$values" > "$INSTALL_WORK/build-cache"
    rm -f -- "$values"
    [ "$(cat "$INSTALL_WORK/build-cache")" = clear ] || return 0
    clear_image_cache "$release" "${5:-}"
}

# Stores the choice about Docker's build cache as the journal's setting for its updates.
store_build_cache_choice() {
    run_in_app php artisan journal:build-cache "$(cat "$INSTALL_WORK/build-cache")" > /dev/null 2>&1 || :
}

# What the user still does to reach the journal: point a served domain at this server, send their proxy to the
# journal's port, or over SSH forward the port of an install at the machine itself; nothing when it is reached already.
remote_reach_line() {
    local port server domain
    domain=$(read_setting JOURNAL_DOMAIN)
    port=$(read_setting APP_PORT)
    if [ -n "$domain" ]; then
        host_points_here "$domain" || print_text menu.domain_not_here domain "$domain"
        return 0
    fi
    case "$1" in
        https://*)
            print_text menu.proxy_to_port port "$port"
            return 0
            ;;
    esac
    [ -n "${SSH_CONNECTION:-}" ] || return 0
    [ "$(read_setting JOURNAL_ON_SERVER)" != yes ] || return 0
    server=$(printf '%s\n' "$SSH_CONNECTION" | cut -d ' ' -f 3)
    print_text menu.ssh_tunnel port "$port" user "$(id -un)" server "$server"
}

quit_install() {
    print_text menu.quit >&2
    exit 1
}
