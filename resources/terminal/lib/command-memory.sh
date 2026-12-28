# Reads how much memory the programs of a command hold, here and in the containers it reached. Reads end-programs.sh and
# command-times.sh of the same folder, which go into a container with it, and container-programs.sh for the rest.

# The most seconds between two looks, while the command takes more and once it no longer does. The first come sooner, each
# after twice the pause before it, as a short command is over by then and one look starts many programs.
MEMORY_SECONDS=15
STEADY_SECONDS=60

# Programs that do the work of others and may run already, so no mark says whose work it is. Each line holds the words of
# the one that asks for the work and, behind a tab, the words of the one that does it.
WORKERS='(^|[ /])gradlew?( |$)|GradleWrapperMain|launcher\.GradleMain	daemon\.bootstrap\.GradleDaemon|KotlinCompileDaemon
(^|[ /])mvnd( |$)	mvndaemon\.mvnd\.daemon
(^|[ /])(dotnet|msbuild)( |$)	[/-]nodemode:1|VBCSCompiler'

# Words that have Docker build an image, which happens in a program of Docker itself.
BUILDS_IMAGE='(^|[ /])docker(-[a-z]+)?( (image|builder|buildx|compose|-[^ ]+( [^- ][^ ]*)?))*'
BUILDS_IMAGE="$BUILDS_IMAGE (build|bake|up( [^ ]+)* --build)( |\$)"

# Keeps in a file the most memory the command held at one moment, while its first program runs: the kilobytes, and yes
# when a part of its work was not measured.
#   keep_most_memory <folder of the records> <command id> <id of the first program> <file>
keep_most_memory() {
    local look most=0 is_incomplete=no is_built_elsewhere=no pause=1 steady=0 longest
    while kill -0 "$3" 2> /dev/null; do
        look=$(print_memory_of_command "$1" "$2" "$3")
        case "$look" in *' built') is_built_elsewhere=yes ;; esac
        steady=$((steady + 1))
        if [ "${look%% *}" -gt "$most" ]; then
            most=${look%% *}
            is_incomplete=${look#* }
            steady=0
        fi
        [ "$is_built_elsewhere" = no ] || is_incomplete=yes
        printf '%s %s\n' "$most" "$is_incomplete" > "$4.next" && mv -f -- "$4.next" "$4"
        sleep "$pause"
        pause=$((pause * 2))
        longest=$MEMORY_SECONDS
        [ "$steady" -lt 2 ] || longest=$STEADY_SECONDS
        [ "$pause" -le "$longest" ] || pause=$longest
    done
}

# Prints the kilobytes the command holds now, and behind them whether a part is missing: no, yes for a container that
# could not be read, or built for an image Docker makes.
#   print_memory_of_command <folder of the records> <command id> <id of the first program>
print_memory_of_command() {
    local marks processes ids here there state=no
    # One with a line for a program without a mark would keep out what lost the mark on its way.
    marks=$(list_marks | sed '/ -$/d')
    processes=$(list_processes)
    ids="$3 $(marked_with "$marks" "$processes" "$2" | tr '\n' ' ')"
    ids=$(with_children "$processes" "$ids" "$(print_ids "$(printf '%s\n' "$marks" | sed "/ $2\$/d")")")
    # shellcheck disable=SC2046,SC2086
    here=$(print_memory_of $ids $(list_workers "$processes" "$marks" "$ids"))
    # shellcheck disable=SC2034
    there=$(MEASURED=memory && used_in_containers "$1" "$2") || state=yes
    ! print_lines_of "$processes" "$ids" | LC_ALL=C grep -Eq "$BUILDS_IMAGE" || state=built
    printf '%s %s\n' "$((${here#*=} + ${there:-0}))" "$state"
}

# Prints in a container how many kilobytes the command holds there; nothing when that cannot be known.
#   print_used_memory <command id>
print_used_memory() {
    # shellcheck disable=SC2034
    IN_CONTAINER=yes
    # shellcheck disable=SC2046
    ! reads_every_mark || print_memory_of $(list_marked_tree "$1")
}

# Prints the same of every program of the container, for a container the command runs by itself.
print_used_memory_of_all() {
    # shellcheck disable=SC2046
    print_memory_of $(list_process_ids)
}

# The ids of the programs that do work for one of these, though another command or a user started them. One with the mark
# of another command counts for that one: list_workers <processes> <marks> <process ids>
list_workers() {
    local lines clients workers tab
    tab=$(printf '\t')
    lines=$(print_lines_of "$1" "$3")
    printf '%s\n' "$WORKERS" | while IFS="$tab" read -r clients workers; do
        printf '%s\n' "$lines" | cut -d ' ' -f 3- | LC_ALL=C grep -Eq "$clients" || continue
        printf '%s\n' "$1" | LC_ALL=C grep -E "$workers" | cut -d ' ' -f 1
    done | while IFS= read -r workers; do
        case "$(print_ids "$2") $(printf '%s' "$3" | tr '\n' ' ') " in *" $workers "*) ;; *) printf '%s\n' "$workers" ;; esac
    done
}

# The lines of the list that are of these programs: print_lines_of <processes> <process ids>
print_lines_of() {
    printf '%s\n' "$1" | LC_ALL=C grep -E "^($(printf '%s' "$2" | tr -s ' \n' '||' | sed 's/^|//; s/|$//')) "
}

# Adds the kilobytes the programs hold; what several of them share counts once where the machine says so.
#   print_memory_of <process ids...>
print_memory_of() {
    local pid total=0
    if [ ! -d /proc/self ]; then
        total=$(ps -o rss= -p "$(IFS=, && printf '%s' "$*")" 2> /dev/null | paste -sd + - | tr -d ' ')
        printf 'journal-used=%s\n' "$((${total:-0}))"
        return 0
    fi
    for pid in "$@"; do
        total=$((total + $(print_memory_of_one "$pid")))
    done
    printf 'journal-used=%s\n' "$total"
}

# The share of a program in the memory it holds, or all it holds where the machine does not tell its share.
print_memory_of_one() {
    local name size pages
    while read -r name size _; do
        [ "$name" != Pss: ] || { printf '%s\n' "$size" && return 0; }
    done 2> /dev/null < "/proc/$1/smaps_rollup"
    { read -r _ pages _ < "/proc/$1/statm"; } 2> /dev/null || pages=0
    printf '%s\n' "$((pages * $(getconf PAGESIZE 2> /dev/null || echo 4096) / 1024))"
}
