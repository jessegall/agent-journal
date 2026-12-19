# Removes the updater service of a journal from this machine, named journal-updater-<Compose name>.
# Sourced by scripts/uninstall.sh and by the installer, which makes the service in installer/lib/updater-service.sh.

remove_updater_service() {
    if [ "$(uname -s)" = Darwin ]; then
        remove_launchd_updater "$1"
    else
        remove_systemd_updater "$1"
    fi
}

remove_launchd_updater() {
    local plist
    plist=$HOME/Library/LaunchAgents/nl.agent-journal.$1.plist
    rm -f -- "$plist"
    launchctl remove "nl.agent-journal.$1" > /dev/null 2>&1 || :
}

remove_systemd_updater() {
    local units scope
    if [ "$(id -u)" -eq 0 ]; then
        units=${JOURNAL_SYSTEMD_SYSTEM:-/etc/systemd/system}
        scope=--system
    else
        units=${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user
        scope=--user
    fi
    # Disabled while its file is there, as its link in the start-up folder stays otherwise.
    systemctl "$scope" disable "$1.service" > /dev/null 2>&1 || :
    rm -f -- "$units/$1.service"
    systemctl "$scope" daemon-reload > /dev/null 2>&1 || :
    systemctl "$scope" stop "$1.service" > /dev/null 2>&1 || :
}
