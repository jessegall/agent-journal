# Watches whether Docker stands behind the other programs of a Mac, where everything of the journal waits for each of them.

# The normal priority of a program the user opens.
NORMAL_PRIORITY=31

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
    [ "$priority" -ge "$NORMAL_PRIORITY" ] || rounds=$(($(print_number "$(cat "$1/docker-low-rounds" 2> /dev/null)") + 1))
    echo "$rounds" > "$1/docker-low-rounds"
}

# The lowest priority among the running Docker VM processes, including OrbStack, Docker Desktop and Colima.
read_docker_priority() {
    ps -Ao pri=,command= | sed -nE \
        's/^ *([0-9]+) .*([Oo]rbStack Helper.* vmgr|limactl hostagent|com\.docker\.(virtualization|hyperkit)).*/\1/p' \
        | sort -n | head -n 1
}
