#!/bin/sh
# Installs Agent Journal through an independently reviewed host enrollment.
set -eu

main() {
    local folder branch repository email owner_name journal_name system_bridge password private answers
    local request installer enrollment reservation control generation instance policy settings url
    umask 077
    branch=${JOURNAL_BRANCH:-version-6}
    repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal}

    request=${JOURNAL_HOST_REQUEST:?Name the private enrollment request in JOURNAL_HOST_REQUEST.}
    installer=${JOURNAL_HOST_INSTALLER:?Name the independently reviewed host installer in JOURNAL_HOST_INSTALLER.}
    enrollment=$(inspect_host "$installer" "$request")
    folder=$(cat "$request/installation")
    if [ "$enrollment" = existing ]; then
        sh "$installer" activate "$request"
        return
    fi
    [ "$enrollment" = fresh ] || fail "Could not identify the installation."
    policy=$(cat "$request/policy")
    settings=$policy/runtime.env
    private=$(make_private_folder)
    trap "rm -rf -- '$private'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    download_branch "$repository" "$branch" "$private/branch.tar.gz"
    journal_name=${JOURNAL_NAME:-$(read_install_setting "$settings" JOURNAL_NAME Journal)}
    owner_name=${JOURNAL_OWNER_NAME:-$(id -un)}
    email=${JOURNAL_OWNER_EMAIL:-$(read_install_setting "$settings" JOURNAL_OWNER_EMAIL owner@journal.local)}
    system_bridge=${JOURNAL_SYSTEM_BRIDGE:-$(read_install_setting "$settings" JOURNAL_SYSTEM_BRIDGE off)}
    url=$(read_install_setting "$settings" APP_URL http://127.0.0.1:54700)
    if can_show_menu; then
        prepare_install_menu "$private"
        JOURNAL_BUNDLE=$private/menu/resources/terminal
        TMPDIR=$private
        export JOURNAL_BUNDLE TMPDIR
        . "$JOURNAL_BUNDLE/lib/menu.sh"
        answers=$(show_install_menu "$private" "$journal_name" "$owner_name" "$email") || fail "Nothing was installed."
        journal_name=$(menu_value "$answers" journal)
        owner_name=$(menu_value "$answers" username)
        email=$(menu_value "$answers" email)
        system_bridge=$(menu_value "$answers" systemBridge)
    fi
    check_choices "$journal_name" "$owner_name" "$email" "$system_bridge"
    verify_install_choices "$settings" "$journal_name" "$email" "$system_bridge"
    password=$(read_owner_password)
    prepare_checkout "$private/branch.tar.gz" "$folder"
    reservation=$(sh "$installer" activate "$request")
    instance=$(cat "$reservation/instance")
    generation=$(cat "$instance/active")
    control=$instance/policy/$generation/control.sh
    "$control" wait "$reservation"
    provision_owner "$control" "$reservation" "$password" "$owner_name"
    (cd "$folder" && start_github_cli "$folder")
    print_sign_in "$url" "$email"
}

# The local runner receives only the short-lived handover code when the owner asks to connect.
start_github_cli() {
    local state=storage/installation/github-cli running
    mkdir -p "$state"
    running=$(cat "$state/pid" 2>/dev/null || true)
    [ -z "$running" ] || ! kill -0 "$running" 2>/dev/null || return 0
    nohup sh scripts/github-cli.sh "$1" </dev/null >/dev/null 2>&1 &
}

inspect_host() {
    local installer=$1 request=$2
    case "$request" in /*) ;; *) return 64 ;; esac
    case "$installer" in /*/install-host.sh) ;; *) return 64 ;; esac
    [ -f "$installer" ] && [ ! -L "$installer" ] || return 64
    sh "$installer" inspect "$request"
}

read_install_setting() {
    local setting
    setting=$(sed -n "s/^$2=//p" "$1" | awk 'END { print }') || return
    printf '%s\n' "${setting:-$3}"
}

verify_install_choices() {
    [ "$2" = "$(read_install_setting "$1" JOURNAL_NAME Journal)" ] &&
        [ "$3" = "$(read_install_setting "$1" JOURNAL_OWNER_EMAIL owner@journal.local)" ] &&
        [ "$4" = "$(read_install_setting "$1" JOURNAL_SYSTEM_BRIDGE off)" ] ||
        fail "Review the runtime policy with these installation choices before enrolling."
}

prepare_checkout() {
    local archive=$1 folder=$2
    if [ -e "$folder" ] || [ -L "$folder" ]; then
        [ -d "$folder" ] && [ ! -L "$folder" ] && [ -f "$folder/compose.yaml" ] ||
            fail "The installation folder already exists without an installed checkout."
        return
    fi
    unpack_branch "$archive" "$folder"
}

# A folder only the installing user reads, for the download and the install menu; it is removed on every exit.
make_private_folder() {
    mktemp -d "${TMPDIR:-/tmp}/journal-install.XXXXXXXX"
}

download_branch() {
    echo "Downloading $2"
    curl -fsSL "$1/archive/refs/heads/$2.tar.gz" -o "$3"
}

# The branch's files only, never a git checkout, as the updater keeps them; the installer's own files stay out.
unpack_branch() {
    mkdir -m 700 "$2"
    tar -xzf "$1" --strip-components=1 --exclude='*/installer' --exclude='*/installer/*' -C "$2"
    chmod 700 "$2"
}

# The menu shows when a person sits at a terminal; a headless install names its choices in the environment.
can_show_menu() {
    [ -z "${JOURNAL_OWNER_PASSWORD_FD:-}" ] && (: </dev/tty) 2>/dev/null || return 1
    command -v jq >/dev/null 2>&1 || fail "jq is needed for the install menu: install it, or install without a terminal."
}

# The menu's files come from the downloaded branch into the private folder, and run only from there.
prepare_install_menu() {
    local top
    top=$(tar -tzf "$1/branch.tar.gz" | head -n 1)
    top=${top%%/*}
    mkdir "$1/menu"
    tar -xzf "$1/branch.tar.gz" --strip-components=1 -C "$1/menu" "$top/resources/terminal/lib/menu.sh" \
        "$top/resources/terminal/fill.jq" "$top/resources/terminal/menu-draw.jq" "$top/resources/terminal/menu-step.jq" \
        "$top/installer/menus/install.json" "$top/installer/install-state.jq"
    mkdir -p "$1/menu/resources/terminal/menus"
    cp "$1/menu/installer/menus/install.json" "$1/menu/resources/terminal/menus/install.json"
}

show_install_menu() {
    show_menu install install_public_state "$@" </dev/tty 2>/dev/tty
}

# The menu holds only public values: the password is asked after it, where nothing shows it.
install_public_state() {
    jq -n --arg journal "$2" --arg username "$3" --arg email "$4" -f "$1/menu/installer/install-state.jq"
}

check_choices() {
    [ "${#1}" -ge 1 ] && [ "${#1}" -le 200 ] || fail "The journal name needs 1 to 200 characters."
    [ "${#2}" -ge 1 ] && [ "${#2}" -le 200 ] || fail "Your name needs 1 to 200 characters."
    printf '%s' "$3" | grep -Eq '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+$' || fail "$3 is no email address the journal takes."
    case "$4" in off | on) ;; *) fail "The system bridge is off or on, never $4." ;; esac
}

# The owner's password is typed where nothing echoes it, or read from the descriptor a headless install names; it is
# never written to a file, an argument or the environment.
read_owner_password() {
    if [ -n "${JOURNAL_OWNER_PASSWORD_FD:-}" ]; then
        read_given_password "$JOURNAL_OWNER_PASSWORD_FD"
    elif (: </dev/tty) 2>/dev/null; then
        ask_password
    else
        fail "No terminal to type the owner password: name a descriptor that holds it in JOURNAL_OWNER_PASSWORD_FD."
    fi
}

read_given_password() {
    local password
    case "$1" in '' | *[!0-9]*) fail "JOURNAL_OWNER_PASSWORD_FD names a descriptor by its number." ;; esac
    IFS= read -r password <&"$1" || true
    require_password "$password"
    printf '%s\n' "$password"
}

ask_password() {
    local password repeated
    trap 'stty echo </dev/tty' EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    stty -echo </dev/tty
    printf 'Choose the owner password: ' >/dev/tty
    IFS= read -r password </dev/tty
    printf '\nType it again: ' >/dev/tty
    IFS= read -r repeated </dev/tty
    printf '\n' >/dev/tty
    require_password "$password"
    [ "$password" = "$repeated" ] || fail "The two passwords differ: run the installer again."
    printf '%s\n' "$password"
}

require_password() {
    [ "${#1}" -ge 8 ] || fail "The owner password needs at least 8 characters."
}

provision_owner() {
    printf '%s\n' "$3" | "$1" provision-owner "$2" "$4"
}

print_sign_in() {
    echo
    echo "Agent Journal is running at $1"
    echo "Sign in as $2 with the password you chose"
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
