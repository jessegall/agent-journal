# Lets agents' Docker start on a system that allows only known programs to make user namespaces, such as Ubuntu 24.04 and
# later: the journal's AppArmor profile is added to the system, and the installation names it.
# Sourced by install.sh after install-docker.sh.

AGENT_PROFILE=journal-agent-daemon
APPARMOR_FOLDER="${JOURNAL_APPARMOR_FOLDER:-/etc/apparmor.d}"
NAMESPACE_LIMIT="${JOURNAL_NAMESPACE_LIMIT:-/proc/sys/kernel/apparmor_restrict_unprivileged_userns}"

# Adds the profile when this system needs it, after the user agrees on the screen; without a screen it is added only
# when no password is needed.
allow_agents_docker() {
    local release=$1 shown=$2
    needs_agent_profile || return 0
    ! has_agent_profile "$release" || return 0
    if [ "$shown" = yes ]; then
        gain_admin_rights "$release" "$(text_of agents.profile_password)" ||
            fail "$(text_of agents.profile_refused)"
    elif ! is_admin_without_password; then
        fail "$(text_of agents.profile_rights)"
    fi
    add_agent_profile "$release" || fail "$(text_of agents.profile_failed)"
}

# The system limits user namespaces and its own Docker runs containers under AppArmor; a Docker in a machine of its own,
# such as Docker Desktop, does not.
needs_agent_profile() {
    [ "$(cat "$NAMESPACE_LIMIT" 2> /dev/null)" = 1 ] &&
        docker info --format '{{json .SecurityOptions}}' 2> /dev/null | grep -q 'name=apparmor'
}

has_agent_profile() {
    [ "$(cat "$APPARMOR_FOLDER/$AGENT_PROFILE" 2> /dev/null)" = "$(cat "$1/.docker/agent/apparmor-agent-daemon")" ]
}

is_admin_without_password() {
    [ "$(id -u)" -eq 0 ] || sudo -n true 2> /dev/null
}

# The profile is loaded first, so one the system refuses is never kept; the kept file loads it again at every start.
add_agent_profile() {
    local profile="$1/.docker/agent/apparmor-agent-daemon"
    as_admin apparmor_parser -r "$profile" && as_admin cp "$profile" "$APPARMOR_FOLDER/$AGENT_PROFILE" &&
        as_admin chmod 644 "$APPARMOR_FOLDER/$AGENT_PROFILE"
}

# The compose file starts agents' Docker under the profile the installation names.
# Under rootless Docker the agents' Docker cannot make a user namespace of its own inside the user's one, so it runs as a
# plain Docker-in-Docker there: privileged only inside the user's namespace, which is all a rootless host gives it.
fit_agents_docker() {
    docker_is_rootless || return 0
    set_setting AGENT_DAEMON_IMAGE docker:28-dind
    set_setting AGENT_DAEMON_PRIVILEGED true
    set_setting AGENT_DAEMON_DATA /var/lib/docker
    set_setting AGENT_DAEMON_SOCKET_GROUP 1000
}

docker_is_rootless() {
    docker info --format '{{.SecurityOptions}}' 2> /dev/null | grep -q 'name=rootless'
}

name_agent_profile() {
    ! needs_agent_profile || set_setting AGENT_DAEMON_APPARMOR "$AGENT_PROFILE"
}
