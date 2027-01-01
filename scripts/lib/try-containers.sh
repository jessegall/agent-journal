#!/bin/sh
# The containers of a try, in Docker or, on a machine without it, in its k3s. There they stand beside the pods and no
# part of the cluster: with a network of their own that leads nowhere. Sourced by update.sh; needs random.sh and cluster.sh.

# The control group all containers of a try share in k3s, and the most programs they run together.
TRY_GROUP=journal-try
MOST_TRY_PROGRAMS=1024

# What Docker's ALL stands for, as k3s takes only names.
TRY_CAPABILITIES='CAP_CHOWN CAP_DAC_OVERRIDE CAP_FSETID CAP_FOWNER CAP_MKNOD CAP_NET_RAW CAP_SETGID CAP_SETUID
CAP_SETFCAP CAP_SETPCAP CAP_NET_BIND_SERVICE CAP_SYS_CHROOT CAP_KILL CAP_AUDIT_WRITE'

# Where a container of a try finds the files with its input, and how a program there gets one:
#   sh -c "$TRY_READER" sh <file> <command...>
TRY_INPUT=/try-input
TRY_READER='file=$1; shift; "$@" < "$file"'

# Whether the containers of a try run in the k3s of this machine, looked at once for a whole change.
TRIES_IN_K3S=no

choose_try_place() {
    TRIES_IN_K3S=no
    ! runs_in_cluster . || ! builds_without_docker "$(read_setting JOURNAL_CLUSTER)" || TRIES_IN_K3S=yes
}

# Runs the run, exec or rm of Docker as given; k3s gets the same in its own words: try_docker <arguments of docker...>
try_docker() {
    local action=$1
    if [ "$TRIES_IN_K3S" = no ]; then
        docker "$@"
        return
    fi
    shift
    case $action in
        run) run_k3s_container "$@" ;;
        exec) run_in_k3s_container "$@" ;;
        rm) remove_k3s_container "$@" ;;
        *) return 1 ;;
    esac
}

# Runs k3s's own containerd client as root, which alone may.
run_ctr() {
    if [ "$(id -u)" -eq 0 ]; then
        k3s ctr "$@"
    else
        sudo k3s ctr "$@"
    fi
}

# Runs a container with the options of docker run that a try uses. An option it does not know ends it, so no limit is
# ever left out in silence.
run_k3s_container() {
    local name='' left=$# option image word input='' folder
    limit_try_group && folder=$(make_try_input_folder) || return 125
    while [ "$left" -gt 0 ]; do
        option=$1
        case $option in
            --rm) set -- "$@" --rm; shift; left=$((left - 1)); continue ;;
            # A container left alone writes nowhere, as nobody reads it.
            -d) set -- "$@" --detach --null-io; shift; left=$((left - 1)); continue ;;
            -i) input=$(keep_try_input) || return 125; shift; left=$((left - 1)); continue ;;
            -*) ;;
            *) break ;;
        esac
        word=$2
        shift 2
        left=$((left - 2))
        case $option in
            --name) name=$word ;;
            -e) set -- "$@" --env "$word" ;;
            --cpus) set -- "$@" --cpus "$word" ;;
            --memory) set -- "$@" --memory-limit "$((${word%g} * 1073741824))" ;;
            # The group they share holds these two, and nothing is logged or labelled.
            # No program gets new rights unless asked.
            --memory-swap | --pids-limit | --log-driver | --label) ;;
            # It never fetches an image by itself.
            --pull) [ "$word" = never ] || return 125 ;;
            --security-opt) [ "$word" = no-new-privileges ] || return 125 ;;
            --cap-drop)
                [ "$word" = ALL ] || return 125
                for word in $TRY_CAPABILITIES; do set -- "$@" --cap-drop "$word"; done ;;
            --network)
                case $word in
                    none) ;;
                    container:*)
                        word=$(print_k3s_network "${word#container:}") || return 125
                        set -- "$@" --with-ns "$word" ;;
                    *) return 125 ;;
                esac ;;
            *) return 125 ;;
        esac
    done
    [ "$left" -gt 0 ] && [ -n "$name" ] || return 125
    image=$(print_full_image "$1")
    shift
    left=$((left - 1))
    # The options stand last now; the program of the container goes behind them.
    set -- "$@" --mount "type=bind,src=$folder,dst=$TRY_INPUT,options=rbind:ro"
    set -- "$@" --seccomp --cgroup "/$TRY_GROUP/$name" "$image" "$name"
    [ -z "$input" ] || set -- "$@" sh -c "$TRY_READER" sh "$input"
    while [ "$left" -gt 0 ]; do
        set -- "$@" "$1"
        shift
        left=$((left - 1))
    done
    run_with_input "$input" run_ctr run "$@"
}

# Keeps what comes in as a file the containers of a try read, and prints its name there. The client of k3s loses input, so
# nothing goes in by it.
keep_try_input() {
    local folder name
    folder=$(make_try_input_folder) || return 1
    name=$(random_hex 8)
    cat > "$folder/$name" && chmod 644 "$folder/$name" && printf '%s/%s\n' "$TRY_INPUT" "$name"
}

# The folder of those files, in the private one of this change. Its own modes let the user of a container read it.
make_try_input_folder() {
    local folder
    folder=$(pwd)/.update/work/change/input
    mkdir -p "$folder" && chmod 755 "$folder" && printf '%s\n' "$folder"
}

# Runs a client of k3s, and takes the file with the input away after it: run_with_input <file or nothing> <command...>
run_with_input() {
    local file=$1 status=0
    shift
    "$@" < /dev/null || status=$?
    [ -z "$file" ] || rm -f -- "$(pwd)/.update/work/change/input/${file##*/}"
    return "$status"
}

# The network of a container that runs, as another one joins it: print_k3s_network <name>
print_k3s_network() {
    local task process state
    run_ctr task ls | while read -r task process state; do
        [ "$task" = "$1" ] && [ "$state" = RUNNING ] || continue
        printf 'network:/proc/%s/ns/net\n' "$process"
    done | grep .
}

# Runs a program in a container that runs: run_in_k3s_container [-i] [-e <setting>] <name> <command...>
run_in_k3s_container() {
    local setting='' name input=''
    while :; do
        case $1 in
            -i) input=$(keep_try_input) || return 1; shift ;;
            -e) setting=$2; shift 2 ;;
            *) break ;;
        esac
    done
    name=$1
    shift
    [ -z "$setting" ] || set -- env "$setting" "$@"
    [ -z "$input" ] || set -- sh -c "$TRY_READER" sh "$input" "$@"
    run_with_input "$input" run_ctr task exec --exec-id "try-$(random_hex 8)" "$name" "$@"
}

# Ends a container and takes it away with all it wrote: remove_k3s_container -f -v <name>
remove_k3s_container() {
    local name=$3
    run_ctr task rm -f "$name" > /dev/null 2>&1 || :
    run_ctr container rm "$name"
}

# Whether a container of a try still runs; k3s that does not say so, as while it restarts, counts as yes.
has_try_containers() {
    local names prefix
    prefix=$(print_try_name '')
    if [ "$TRIES_IN_K3S" = yes ]; then
        names=$(run_ctr task ls) || return 0
    else
        names=$(docker ps --format '{{.Names}}' 2> /dev/null) || return 1
    fi
    printf '%s\n' "$names" | grep -q -e "^${prefix}check" -e "^${prefix}app" -e "^${prefix}db"
}

# Makes the group with its limits; fails when the machine takes none.
limit_try_group() {
    local root=
    [ "$(id -u)" -eq 0 ] || root=sudo
    $root sh -c '
        groups=$1
        [ -f "$groups/cgroup.controllers" ] || groups=$groups/pids
        mkdir -p "$groups/$2" && echo "$3" > "$groups/$2/pids.max" || exit 1
        [ ! -f "$groups/$2/memory.swap.max" ] || echo 0 > "$groups/$2/memory.swap.max"
    ' limits "${JOURNAL_CONTROL_GROUPS:-/sys/fs/cgroup}" "$TRY_GROUP" "$MOST_TRY_PROGRAMS"
}

# The full name of an image, which k3s knows it by: postgres:18-alpine is docker.io/library/postgres:18-alpine.
print_full_image() {
    case $1 in
        *.*/* | *:*/* | localhost/*) printf '%s\n' "$1" ;;
        */*) printf 'docker.io/%s\n' "$1" ;;
        *) printf 'docker.io/library/%s\n' "$1" ;;
    esac
}
