# Installs the host updater of a journal as a service of this machine, so the journal can update itself: a systemd unit
# on Linux, for the whole machine as root and for the user otherwise, and a launchd agent on a Mac.
# Sourced by install.sh after the libraries; scripts/lib/templates.sh gives fill_template.

install_updater() {
    local folder=$1 name
    name=journal-updater-$(read_setting COMPOSE_PROJECT_NAME)
    if [ "$(uname -s)" = Darwin ]; then
        install_launchd_updater "$folder" "$name"
    elif command -v systemctl > /dev/null 2>&1; then
        install_systemd_updater "$folder" "$name"
    else
        return 1
    fi
}

install_systemd_updater() {
    local folder=$1 name=$2 units target scope
    if [ "$(id -u)" -eq 0 ]; then
        units=${JOURNAL_SYSTEMD_SYSTEM:-/etc/systemd/system}
        target=multi-user.target
        scope=--system
    else
        units=${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user
        target=default.target
        scope=--user
    fi
    mkdir -p "$units"
    fill_template "$folder/installer/updater/journal-updater.service.in" folder="$folder" target="$target" > "$units/$name.service"
    # The service of a user also runs while that user is signed out.
    [ "$scope" = --system ] || loginctl --no-ask-password enable-linger > /dev/null 2>&1 || :
    systemctl "$scope" daemon-reload && systemctl "$scope" enable "$name.service" > /dev/null 2>&1
    # A restart, not a start: an updater that already runs takes up the script of this release.
    systemctl "$scope" restart "$name.service" > /dev/null 2>&1
}

install_launchd_updater() {
    local folder=$1 name=$2 agents plist
    agents=$HOME/Library/LaunchAgents
    plist=$agents/nl.agent-journal.$name.plist
    mkdir -p "$agents"
    fill_template "$folder/installer/updater/journal-updater.plist.in" folder="$folder" label="nl.agent-journal.$name" > "$plist"
    launchctl unload "$plist" > /dev/null 2>&1 || :
    launchctl load -w "$plist"
}
