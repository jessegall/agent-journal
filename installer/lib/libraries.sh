# The installer's shell libraries, which install.sh and every step of the installer load from the release.

# Loads the release's libraries, the texts and, while the installer shows its screens, the menu library.
load_installer_libraries() {
    local library
    for library in settings random artifact-viewer ports demos networks lock installation github-key release templates jq docker-removal image-cleanup disk-room updater-removal cluster-journal build image-inputs pull-images update-status; do
        # shellcheck disable=SC1090
        . "$1/scripts/lib/$library.sh"
    done
    for library in process-tree install-menu location-screens address-checks install-location install-progress \
        machine-inspection install-existing install-docker agents-docker client updater-service cluster cluster-steps; do
        # shellcheck disable=SC1090
        . "$1/installer/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . "$1/resources/terminal/lib/texts.sh"
    if [ -n "${JOURNAL_BUNDLE:-}" ]; then
        # shellcheck disable=SC1091
        . "$JOURNAL_BUNDLE/lib/menu.sh"
    fi
}

# Writes why the install stopped where the installer shows it, and ends the step.
fail() {
    if [ -n "${INSTALL_FAILURE:-}" ]; then
        printf '%s\n' "$1" > "$INSTALL_FAILURE"
    else
        printf '%s\n' "$1" >&2
    fi
    exit 1
}
