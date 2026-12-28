# Watches whether Docker stands behind the other programs of a Mac, where everything of the journal waits for each of them.

# A program of a user has 31 or more; what stands at this or below waits for all of those.
LOW_PRIORITY=20

# Writes how many rounds in a row Docker had a low priority, for the journal to read; nothing where its app is not known
# or does not run. One low round says little, as a thread can be put back for a moment:
#   report_docker_priority <updates folder>
report_docker_priority() {
    local priority rounds
    [ "$(uname)" = Darwin ] || return 0
    priority=$(read_docker_priority)
    if [ -z "$priority" ]; then
        rm -f -- "$1/docker-low-rounds"
        return 0
    fi
    rounds=0
    [ "$priority" -gt "$LOW_PRIORITY" ] || rounds=$(($(cat "$1/docker-low-rounds" 2> /dev/null || echo 0) + 1))
    echo "$rounds" > "$1/docker-low-rounds"
}

# The priority of the program that runs the machine of Docker: OrbStack's, or that of Colima. The window of the app says
# nothing, as macOS puts a hidden window back.
read_docker_priority() {
    ps -Ao pri=,command= | sed -nE 's/^ *([0-9]+) .*(OrbStack Helper.* vmgr|limactl hostagent).*/\1/p' | sort -n | head -n 1
}
