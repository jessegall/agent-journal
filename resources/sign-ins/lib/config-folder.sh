# Where programs keep their settings on this machine, for the parts that find a sign-in. The journal puts it in the line
# someone runs, and the updater sources it:
#   . resources/sign-ins/lib/config-folder.sh

# Prints the folder in which each program has a folder of its own.
print_config_folder() {
    if [ "$(uname -s)" = Darwin ]; then
        printf '%s\n' "$HOME/Library/Application Support"
        return
    fi
    printf '%s\n' "${XDG_CONFIG_HOME:-$HOME/.config}"
}
