# Reads how much memory the programs of a command hold, here and in the containers it reached. Reads end-programs.sh and
# command-times.sh of the same folder, which go into a container with it, and container-programs.sh for the rest. Here
# jq reads the list of programs, which one look makes for every command; in a container the shell reads them itself.

# The most seconds between two looks, while the command takes more and once it no longer does. The first come sooner, each
# after twice the pause before it, as a short command is over by then.
MEMORY_SECONDS=15
STEADY_SECONDS=60
# The kilobytes a share of memory may move by, beside a sixteenth, while the command takes no more.
STEADY_KILOBYTES=4096
# The kilobytes a share moves by when another program ends, which is no reason to write the most down again.
DRIFT_KILOBYTES=512

# Programs that do the work of others and may run already, so no mark says whose work it is. Each line holds the words of
# the one that asks for the work and, behind a tab, the words of the one that does it.
WORKERS='(^|[ /])gradlew?( |$)|GradleWrapperMain|launcher\.GradleMain	daemon\.bootstrap\.GradleDaemon|KotlinCompileDaemon
(^|[ /])mvnd( |$)	mvndaemon\.mvnd\.daemon
(^|[ /])(dotnet|msbuild)( |$)	[/-]nodemode:1|VBCSCompiler'

# Words that have Docker build an image, which happens in a program of Docker itself.
BUILDS_IMAGE='(^|[ /])docker(-[a-z]+)?( (image|builder|buildx|compose|-[^ ]+( [^- ][^ ]*)?))*'
BUILDS_IMAGE="$BUILDS_IMAGE (build|bake|up( [^ ]+)* --build)( |\$)"

# Reads the list of programs, or makes it from what the machine tells, and says what the command holds of it: whether it
# builds an image, the kilobytes where the machine lists them, and the ids of its programs; absent when its first one is
# not listed. A list made here follows, under a first line that tells one list from another.
MEMORY_PROGRAM='
def listed_by_ps:
    split("\u0002\n") as [$plain, $marked]
    | (($marked // "") | split("\n") | map(capture("^ *(?<pid>[0-9]+) (?<line>.*)$") | {(.pid): .line}) | add // {}) as $full
    | $plain | split("\n")
    | map(capture("^ *(?<pid>[0-9]+) +(?<parent>[0-9]+) +(?<kilobytes>[0-9]+) +(?<line>.*)$")
        | . as $row
        | ($full[$row.pid] // "") as $all
        | [if ($all | startswith($row.line))
            then $all[($row.line | length):] | scan(" JOURNAL_SEGMENT=([0-9A-Za-z]+)(?= |$)")
            else empty end]
        | $row + {mark: (if length == 1 then .[0][0] else "-" end)});
def listed_by_proc:
    reduce (split("==> /proc/")[1:][] | split(" <==\n") | (.[0] | split("/")) as [$pid, $name]
        | {$pid, $name, text: (.[1:] | join(" <==\n") | split("\n==> /dev/null")[0] // "")}) as $file
        ({}; .[$file.pid][$file.name] = $file.text)
    | to_entries
    | map(.value.status as $status | select($status != null)
        | ($status | capture("Uid:\\s*(?<user>[0-9]+)")) as $owner
        | select($owner.user == $user)
        | {pid: .key, kilobytes: "0", parent: ($status | capture("PPid:\\s*(?<id>[0-9]+)") | .id),
            line: ((.value.cmdline // "") | gsub("[\u0001\n]+"; " ") | sub(" $"; "")),
            mark: ([(.value.environ // "") | split("\u0001")[] | select(test("^JOURNAL_SEGMENT=[0-9A-Za-z]+$"))
                | split("=")[1]] | .[0] // "-")});
def written: "\(.pid) \(.parent) \(.kilobytes) \(.mark) \(.line)";
def read_back:
    split("\n")[1:]
    | map(capture("^(?<pid>[0-9]+) (?<parent>[0-9]+) (?<kilobytes>[0-9]+) (?<mark>[^ ]+) (?<line>.*)$"));
def with_children($rows; $others):
    . as $family
    | (reduce $rows[] as $row ($family;
        if .[$row.parent] and ($others[$row.pid] | not) then .[$row.pid] = true else . end)) as $next
    | if ($next | length) == ($family | length) then $family else $next | with_children($rows; $others) end;
def held:
    . as $rows
    | if any($rows[]; .pid == $first) | not then "absent" else
        (reduce ($rows[] | select(.mark != "-" and .mark != $id)) as $row ({}; .[$row.pid] = true)) as $others
        | (reduce ($rows[] | select(.mark == $id and .pid != "1")) as $row ({($first): true}; .[$row.pid] = true)
            | with_children($rows; $others)) as $family
        | [$rows[] | select($family[.pid])] as $members
        | [($workers | split("\n")[]) | split("\t") as [$clients, $does]
            | select(any($members[]; .line | test($clients)))
            | $rows[] | select(.mark == "-" and ($family[.pid] | not) and ("\(.pid) \(.parent) \(.line)" | test($does)))]
        as $helpers
        | ($members + $helpers | unique_by(.pid)) as $all
        | (if any($members[]; .line | test($builds)) then "built" else "no" end) as $state
        | "\($state) \([$all[].kilobytes | tonumber] | add // 0) \([$all[].pid] | join(" "))"
    end;
if $from == "list" then read_back | held
else (if $from == "ps" then listed_by_ps else listed_by_proc end) as $rows
    | ($rows | held), (now | tostring), ($rows[] | written)
end
'

# The user whose programs are listed, asked once.
MEMORY_USER=

# Prints what jq makes the list of: the programs of this user with their marks.
print_programs() {
    local folder files=''
    if [ ! -d /proc/self ]; then
        ps -xww -o pid=,ppid=,rss=,args= -U "$MEMORY_USER"
        printf '\002\n'
        ps -xwwE -o pid=,command= -U "$MEMORY_USER"
        return
    fi
    for folder in /proc/[0-9]*; do
        files="$files $folder/status $folder/environ $folder/cmdline"
    done
    # shellcheck disable=SC2086
    print_files $files | tr '\000' '\001'
}

# Reads with jq: read_memory_look <command id> <id of the first program> list|ps|proc
read_memory_look() {
    jq -Rrs --arg id "$1" --arg first "$2" --arg from "$3" --arg user "$MEMORY_USER" --arg workers "$WORKERS" \
        --arg builds "$BUILDS_IMAGE" "$MEMORY_PROGRAM"
}

# Looks at the machine itself: print_memory_look <command id> <id of the first program>
print_memory_look() {
    local from=ps
    [ ! -d /proc/self ] || from=proc
    [ -n "$MEMORY_USER" ] || MEMORY_USER=$(id -u)
    print_programs | read_memory_look "$1" "$2" "$from"
}

# Keeps in a file the most memory the command held at one moment, while its first program runs: the kilobytes, and yes
# when a part of its work was not measured.
#   keep_most_memory <folder of the records> <command id> <id of the first program> <file>
keep_most_memory() {
    local looks
    looks=$(print_looks_folder "$1")
    MEMORY_USER=$(id -u)
    start_memory_pace
    : > "$4.looked"
    while kill -0 "$3" 2> /dev/null; do
        if record_memory "$1" "$2" "$3" "$4" "$looks" "$4.looked"; then
            count_missed_look 0 "$looks"
        else
            count_missed_look 2 "$looks"
        fi
        pace_memory "$4" 1
        sleep "$MEMORY_PAUSE"
    done
}

# The folder every command of the machine shares its list of programs in, beside the folders of the chats.
print_looks_folder() {
    local chats=${1%/*/*}
    # A folder of another user takes no list, so the commands then share one among themselves.
    [ -w "$chats" ] && { [ ! -d "$chats/.programs" ] || [ -w "$chats/.programs" ]; } || chats=$1
    printf '%s/.programs\n' "$chats"
}

# Counts the looks in a row that another command held, and frees the claim of one that was cut off while it made the
# list: count_missed_look <status of the look> <folder of the list>
count_missed_look() {
    if [ "$1" -eq 0 ]; then
        MEMORY_MISSED=0
        return 0
    fi
    MEMORY_MISSED=$((MEMORY_MISSED + 1))
    [ "$MEMORY_MISSED" -lt 3 ] || rm -f -- "$2/claim"
}

# The seconds to the next look, what the last one saw and how many looks in a row saw no more.
start_memory_pace() {
    MEMORY_PAUSE=0
    MEMORY_MOST=0
    MEMORY_STEADY=0
    MEMORY_MISSED=0
}

# Sets the pause before the next look, of at least the given seconds: pace_memory <file> <seconds>
pace_memory() {
    local most=0 longest=$MEMORY_SECONDS
    [ ! -f "$1" ] || read -r most _ < "$1" || :
    MEMORY_STEADY=$((MEMORY_STEADY + 1))
    if [ "$most" -gt "$((MEMORY_MOST + MEMORY_MOST / 16 + STEADY_KILOBYTES))" ]; then
        MEMORY_MOST=$most
        MEMORY_STEADY=0
    fi
    [ "$MEMORY_STEADY" -lt 2 ] || longest=$STEADY_SECONDS
    MEMORY_PAUSE=$((MEMORY_PAUSE * 2))
    [ "$MEMORY_PAUSE" -gt 0 ] || MEMORY_PAUSE=1
    [ "$MEMORY_PAUSE" -le "$longest" ] || MEMORY_PAUSE=$longest
    [ "$MEMORY_PAUSE" -ge "$2" ] || MEMORY_PAUSE=$2
}

# Looks once and keeps the most in the file; 2 when another command was just making the list this one needs.
#   record_memory <folder of the records> <command id> <first program> <file> <folder of the list> <file of this one>
record_memory() {
    local look most=-1 state=no new_state
    look=$(sample_memory "$1" "$2" "$3" "$5" "$6") || return 2
    # A look that ends after its command writes nothing, as its files may be removed already.
    kill -0 "$3" 2> /dev/null || return 0
    [ "${look#* }" != built ] || : > "$4.built"
    [ ! -f "$4" ] || read -r most state < "$4" || :
    new_state=$state
    if [ ! -f "$4" ] || [ "${look%% *}" -gt "$((most + DRIFT_KILOBYTES))" ]; then
        new_state=${look#* }
        most=${look%% *}
    elif [ ! -f "$4.built" ] || [ "$state" = yes ]; then
        return 0
    fi
    [ ! -f "$4.built" ] || new_state=yes
    printf '%s %s\n' "$most" "$new_state" > "$4.next" && mv -f -- "$4.next" "$4"
}

# Prints what the command holds, by the list another command just made or one made here for every command. The file of
# this command holds which list it read last and since when, so it reads none twice. It gives 2, and waits for nobody,
# while another one is making the list.
#   sample_memory <folder of the records> <command id> <first program> <folder of the list> <file of this one>
sample_memory() {
    local list="$4/list" claim="$4/claim" read_before='' list_name='' look='' newline='
'
    [ ! -f "$5" ] || read -r read_before < "$5" || :
    if [ -f "$list" ] && [ ! "$5" -nt "$list" ] && { read -r list_name < "$list"; } 2> /dev/null &&
        [ "$list_name" != "$read_before" ]; then
        look=$(read_memory_look "$2" "$3" list < "$list")
    fi
    case "$look" in
        '' | absent)
            [ -d "$4" ] || mkdir -p "$4"
            # A file that is made only when it is not there is the claim.
            (umask 077 && set -C && : > "$claim") 2> /dev/null || return 2
            look=$(print_memory_look "$2" "$3")
            list_name=${look#*"$newline"}
            printf '%s\n' "$list_name" >| "$claim" && mv -f -- "$claim" "$list"
            list_name=${list_name%%"$newline"*}
            look=${look%%"$newline"*}
            ;;
    esac
    ! kill -0 "$3" 2> /dev/null || printf '%s\n' "$list_name" > "$5"
    print_held_memory "$1" "$2" "$look"
}

# Prints the kilobytes the command holds now, and behind them whether a part is missing: no, yes for a container that
# could not be read, or built for an image Docker makes.
#   print_memory_of_command <folder of the records> <command id> <id of the first program>
print_memory_of_command() {
    local look newline='
'
    look=$(print_memory_look "$2" "$3")
    print_held_memory "$1" "$2" "${look%%"$newline"*}"
}

# Adds to what was read of the list what is read elsewhere: print_held_memory <folder of the records> <id> <read>
print_held_memory() {
    local folder=$1 command_id=$2 state=no kilobytes=0 here there='' record
    # shellcheck disable=SC2086
    set -- $3
    if [ "${1:-absent}" != absent ]; then
        state=$1
        kilobytes=$2
        shift 2
        if [ -d /proc/self ]; then
            here=$(print_memory_of "$@")
            kilobytes=${here#*=}
        fi
    fi
    for record in "$folder/$command_id".*; do
        [ -f "$record" ] || continue
        if ! there=$(MEASURED=memory && used_in_containers "$folder" "$command_id") && [ "$state" = no ]; then
            state=yes
        fi
        break
    done
    printf '%s %s\n' "$((kilobytes + ${there:-0}))" "$state"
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
    # One that ended holds nothing.
    [ "$pages" -gt 0 ] || { echo 0 && return 0; }
    printf '%s\n' "$((pages * $(getconf PAGESIZE 2> /dev/null || echo 4096) / 1024))"
}
