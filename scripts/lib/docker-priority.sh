# Watches whether Docker stands behind the other programs of a Mac, where everything of the journal waits for each of them.

# The normal priority of a program the user opens.
NORMAL_PRIORITY=31

# Writes how many rounds in a row Docker had a low priority, for the journal to read; nothing where its app is not known
# or does not run. One low round says little, as a thread can be put back for a moment:
#   report_docker_priority <updates folder>
report_docker_priority() {
    local priority rounds=0 before=''
    # What machine this is never changes, so it is asked once.
    MACHINE_SYSTEM=${MACHINE_SYSTEM:-$(uname)}
    [ "$MACHINE_SYSTEM" = Darwin ] || return 0
    priority=$(read_docker_priority)
    if [ -z "$priority" ]; then
        [ ! -e "$1/docker-low-rounds" ] || rm -f -- "$1/docker-low-rounds"
        return 0
    fi
    if [ "$priority" -lt "$NORMAL_PRIORITY" ]; then
        [ ! -f "$1/docker-low-rounds" ] || read -r before < "$1/docker-low-rounds" || :
        rounds=$(($(print_number "$before") + 1))
    fi
    echo "$rounds" > "$1/docker-low-rounds"
}

# The lowest priority among the running Docker VM processes, including OrbStack, Docker Desktop and Colima.
read_docker_priority() {
    ps -Ao pri=,command= | {
        lowest=
        while read -r priority command; do
            case "$command" in
                *[Oo]rbStack\ Helper*\ vmgr* | *'limactl hostagent'* | *com.docker.virtualization* | *com.docker.hyperkit*) ;;
                *) continue ;;
            esac
            [ -n "$lowest" ] && [ "$lowest" -le "$priority" ] || lowest=$priority
        done
        [ -z "$lowest" ] || printf '%s\n' "$lowest"
    }
}
