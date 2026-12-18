# Removes Docker from this machine, by the way it was installed: the packages of apt or dnf, or Docker Desktop on a
# Mac. Sourced by the installer, which takes back a Docker it installed when the install stops, and by the uninstall.

# Runs a command with administrator rights: as it is for root, through sudo, which asks for the password, otherwise.
as_admin() {
    if [ "$(id -u)" -eq 0 ]; then
        "$@"
    else
        sudo "$@"
    fi
}

# The way Docker was installed on this machine, as the remove_<way>_docker steps name it; nothing for any other.
find_docker_install_way() {
    if [ "$(uname -s)" = Darwin ]; then
        [ ! -d /Applications/Docker.app ] || printf 'mac\n'
    elif command -v dpkg > /dev/null 2>&1 && dpkg -s docker-ce > /dev/null 2>&1; then
        printf 'apt\n'
    elif command -v rpm > /dev/null 2>&1 && rpm -q docker-ce > /dev/null 2>&1; then
        printf 'dnf\n'
    fi
}

# Whether Docker can be removed here without asking anyone: a known way, and administrator rights that need no password.
can_remove_docker() {
    [ -n "$(find_docker_install_way)" ] || return 1
    [ "$(id -u)" -eq 0 ] || sudo -n true > /dev/null 2>&1
}


# Waits for a package step still running, such as the install that Esc left, to let go of its lock first.
remove_apt_docker() {
    as_admin apt-get -o DPkg::Lock::Timeout=600 purge -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin \
        docker-ce-rootless-extras &&
        remove_docker_files /etc/apt/sources.list.d/docker.list /etc/apt/keyrings/docker.asc
}

remove_dnf_docker() {
    as_admin dnf remove -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin \
        docker-ce-rootless-extras &&
        remove_docker_files /etc/yum.repos.d/docker-ce.repo
}

remove_apt_compose_docker() {
    as_admin apt-get -o DPkg::Lock::Timeout=600 purge -y docker-compose-plugin
}

remove_dnf_compose_docker() {
    as_admin dnf remove -y docker-compose-plugin
}

remove_mac_docker() {
    [ ! -x /Applications/Docker.app/Contents/MacOS/uninstall ] || as_admin /Applications/Docker.app/Contents/MacOS/uninstall
    remove_docker_files /Applications/Docker.app
}

remove_docker_files() {
    as_admin rm -rf -- "$@"
}
