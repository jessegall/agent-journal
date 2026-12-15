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
        gain_admin_rights "$release" "Agents work in a Docker of their own. This system only lets it start once a rule for it is added, which needs your password once." ||
            fail "Nothing was installed: the Docker that agents work in does not start without that rule."
    elif ! is_admin_without_password; then
        fail "This system needs a rule for the Docker that agents work in, which takes administrator rights: run the install line in a terminal, or as root."
    fi
    add_agent_profile "$release" || fail "The rule for agents' Docker could not be added: nothing was installed."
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
name_agent_profile() {
    ! needs_agent_profile || set_setting AGENT_DAEMON_APPARMOR "$AGENT_PROFILE"
}
