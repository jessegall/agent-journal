# Reads how much processor time the programs of a command used, from /proc: a container has no ps of its own. Reads
# end-programs.sh of the same folder, which goes into a container with it, and container-programs.sh for the rest.

# Programs whose work is done somewhere else, so their own time does not say whether that work goes on.
WORKS_ELSEWHERE='docker docker-compose docker-buildx podman kubectl ssh scp sftp rsync'
WORKS_ELSEWHERE="$WORKS_ELSEWHERE psql pg_dump pg_restore mysql mysqldump mariadb mariadb-dump"

# Prints how much a command used on this machine and in the containers it reached, in hundredths of a second; 1 when
# that is not known.
#   print_used_by_command <folder of the records> <command id>
print_used_by_command() {
    local here there
    # shellcheck disable=SC2046
    here=$(print_sum_of $(list_marked_tree "$2"))
    there=$(used_in_containers "$1" "$2") && [ -n "$here" ] || return 1
    printf '%s\n' "$((${here#*=} + there))"
}

# Prints in a container how much the command used there, in hundredths of a second; nothing when that cannot be known.
#   print_used_time <command id>
print_used_time() {
    IN_CONTAINER=yes
    # shellcheck disable=SC2046
    ! reads_every_mark || print_sum_of $(list_marked_tree "$1")
}

# The programs with the mark of the command, and what they started that lost it.
list_marked_tree() {
    local marks processes
    marks=$(list_marks)
    processes=$(list_processes)
    with_children "$processes" "$(marked_with "$marks" "$processes" "$1")" "$(print_ids "$marks")"
}

# Prints the same of every program of the container but this one, for a container the command runs by itself.
print_used_time_of_all() {
    # shellcheck disable=SC2046
    print_sum_of $(list_process_ids)
}

# The id of every program of the container but this one.
list_process_ids() {
    local folder
    for folder in /proc/[0-9]*; do
        [ "${folder##*/}" = "$$" ] || printf '%s\n' "${folder##*/}"
    done
}

# Adds the time of the programs and of what they started that ended: print_sum_of <process ids...>
print_sum_of() {
    local pid line name total=0
    for pid in "$@"; do
        { read -r line < "/proc/$pid/stat"; } 2> /dev/null || continue
        name=${line#*\(}
        name=${name%\)*}
        if is_only_client "$pid" "$name"; then
            continue
        fi
        case " $WORKS_ELSEWHERE " in *" $name "*) return 0 ;; esac
        # Behind the name stand the state and ten more; then the time of the program and of the ended ones.
        # shellcheck disable=SC2086
        set -- ${line##*\) }
        total=$((total + ${12} + ${13} + ${14} + ${15}))
    done
    printf 'journal-used=%s\n' "$total"
}

# Whether the program only passes on what runs in a container the journal marked, whose time is read there.
is_only_client() {
    case "$2" in docker*) ;; *) return 1 ;; esac
    { tr '\000' ' ' < "/proc/$1/cmdline"; } 2> /dev/null | grep -Eq 'JOURNAL_SEGMENT|journal\.segment='
}
