# Lets agents' Docker start on a system that allows only known programs to make user namespaces, such as Ubuntu 24.04 and
# later: the journal's AppArmor profile is added to the system, and the installation names it.
# Sourced by install.sh after install-docker.sh.

AGENT_PROFILE=journal-agent-daemon
PROJECT_PROFILE=journal-rootlesskit
APPARMOR_FOLDER="${JOURNAL_APPARMOR_FOLDER:-/etc/apparmor.d}"
NAMESPACE_LIMIT="${JOURNAL_NAMESPACE_LIMIT:-/proc/sys/kernel/apparmor_restrict_unprivileged_userns}"
SUBUID_FILE="${JOURNAL_SUBUID_FILE:-/etc/subuid}"
SUBGID_FILE="${JOURNAL_SUBGID_FILE:-/etc/subgid}"
# A project's own rootless Docker inside the agents' Docker maps 100000 and up: 262144 ids leave it room.
NESTED_IDS=262144
FIRST_FREE_ID=100000

# Adds the profile when this system needs it, after the user agrees on the screen; without a screen it is added only
# when no password is needed.
allow_agents_docker() {
    local release=$1 shown=$2
    needs_agent_profile || return 0
    ! has_agent_profile "$release" || return 0
    if [ "$shown" = yes ]; then
        gain_admin_rights "$release" "$(print_text agents.profile_question)" "$(print_text agents.profile_gets)" \
            "$(print_text agents.profile_accept)" ||
            fail "$(print_text agents.profile_refused)"
    elif ! is_admin_without_password; then
        fail "$(print_text agents.profile_rights)"
    fi
    add_agent_profile "$release" || fail "$(print_text agents.profile_failed)"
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

# Lets the rootless Docker of each project start on a host that restricts user namespaces: its rootlesskit gets the
# journal's profile. Without the rights to add it, only projects' own Docker is missing.
allow_projects_docker() {
    local release=$1
    needs_project_profile "$release" || return 0
    if ! is_admin_without_password; then
        printf '%s\n' "$(print_text agents.project_profile_skipped)" >&2
        return 0
    fi
    add_project_profile "$release" || printf '%s\n' "$(print_text agents.project_profile_skipped)" >&2
}

# The host limits user namespaces, can load profiles, and does not hold this profile yet.
needs_project_profile() {
    [ "$(cat "$NAMESPACE_LIMIT" 2> /dev/null)" = 1 ] && command -v apparmor_parser > /dev/null 2>&1 &&
        [ "$(cat "$APPARMOR_FOLDER/$PROJECT_PROFILE" 2> /dev/null)" != "$(cat "$1/.docker/project/apparmor-rootlesskit")" ]
}

# Loaded first, so one the system refuses is never kept; the kept file loads it again at every start.
add_project_profile() {
    local profile="$1/.docker/project/apparmor-rootlesskit"
    as_admin apparmor_parser -r "$profile" && as_admin cp "$profile" "$APPARMOR_FOLDER/$PROJECT_PROFILE" &&
        as_admin chmod 644 "$APPARMOR_FOLDER/$PROJECT_PROFILE"
}

# Under rootless Docker the agents' Docker cannot make a user namespace of its own inside the user's one, so it runs as a
# plain Docker-in-Docker there: privileged only inside the user's namespace, which is all a rootless host gives it.
fit_agents_docker() {
    is_docker_rootless || return 0
    set_setting AGENT_DAEMON_IMAGE docker:28-dind
    set_setting AGENT_DAEMON_PRIVILEGED true
    set_setting AGENT_DAEMON_DATA /var/lib/docker
    set_setting AGENT_DAEMON_SOCKET_GROUP 1000
}

is_docker_rootless() {
    docker info --format '{{.SecurityOptions}}' 2> /dev/null | grep -q 'name=rootless'
}

# The compose file starts agents' Docker under the profile the installation names.
name_agent_profile() {
    ! needs_agent_profile || set_setting AGENT_DAEMON_APPARMOR "$AGENT_PROFILE"
}

# Under rootless Docker the user's own id range bounds the agents' Docker, too small for a project's own Docker inside
# it: a range is added after the user agrees on the screen, or without a screen when no password is needed. Without it
# only projects' own Docker is missing.
widen_user_ids() {
    local release=$1 shown=$2
    is_docker_rootless || return 0
    ! has_nested_ids || return 0
    if [ "$shown" = yes ]; then
        gain_admin_rights "$release" "$(print_text agents.ids_question)" "$(print_text agents.ids_gets)" \
            "$(print_text agents.ids_accept)" "$(print_text agents.not_now)" || { skip_nested_ids; return 0; }
    elif ! is_admin_without_password; then
        skip_nested_ids
        return 0
    fi
    add_nested_ids || skip_nested_ids
}

has_nested_ids() {
    [ "$(count_ids "$SUBUID_FILE")" -ge "$NESTED_IDS" ] && [ "$(count_ids "$SUBGID_FILE")" -ge "$NESTED_IDS" ]
}

# How many ids the file gives the user, over all of the user's lines.
count_ids() {
    local total=0 count
    for count in $(grep "^$(id -un):" "$1" 2> /dev/null | cut -d: -f3); do
        total=$((total + count))
    done
    printf '%s' "$total"
}

# One more range after every range either file gives out, then the user's Docker starts again to map it.
add_nested_ids() {
    local start end
    start=$(free_id_start)
    end=$((start + NESTED_IDS - 1))
    as_admin usermod --add-subuids "$start-$end" --add-subgids "$start-$end" "$(id -un)" &&
        systemctl --user restart docker
}

# The first id after the highest one the files give out, and never below the usual first one.
free_id_start() {
    local highest=$FIRST_FREE_ID line start count
    for line in $(cut -d: -f2,3 "$SUBUID_FILE" "$SUBGID_FILE" 2> /dev/null); do
        start=${line%%:*}
        count=${line#*:}
        [ $((start + count)) -le "$highest" ] || highest=$((start + count))
    done
    printf '%s' "$highest"
}

skip_nested_ids() {
    printf '%s\n' "$(print_text agents.ids_skipped)" >&2
}
