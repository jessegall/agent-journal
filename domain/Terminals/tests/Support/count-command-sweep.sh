#!/bin/sh
# Counts the external programs a sweep starts for synthetic chat folders: count-command-sweep.sh [cleaned]
# With cleaned it counts the round that clears away agents that were cleaned up.
set -eu

make_bundle() {
    local part
    mkdir -p "$fixture/bundle/lib/programs" "$fixture/bundle/lib/staying" "$fixture/bundle/lib/sign-ins"
    cp resources/terminal/lib/*.sh "$fixture/bundle/lib/"
    cp domain/Projects/resources/checkout/lib/copy-state.sh "$fixture/bundle/lib/"
    cp domain/Terminals/resources/terminal/lib/programs/terminal.sh "$fixture/bundle/lib/programs/"
    cp resources/terminal-drivers/*/lib/staying/*.txt "$fixture/bundle/lib/staying/"
    cp resources/terminal-drivers/codex/lib/sign-ins/codex.sh "$fixture/bundle/lib/sign-ins/"

    cp resources/terminal/end-commands.sh "$fixture/sweep-source.sh"
    for part in end_commands_of sweep_containers sweep_copies sweep_chats share_left_sessions \
            sweep_dated_copies sweep_temporary_folders send_folder_sizes release_left_sign_ins; do
        sed "s/ $part / SWEEP_PART=$part $part /g" "$fixture/sweep-source.sh" > "$fixture/sweep-next.sh"
        mv "$fixture/sweep-next.sh" "$fixture/sweep-source.sh"
    done
    sed '/^main "\$@"$/i\
export SWEEP_PID=$$\
' "$fixture/sweep-source.sh" | sed \
        -e 's/\[ ! -d \/proc\/self \] || return 1/:/' -e 's/if \[ -r \/proc\/loadavg \]; then/if false; then/' \
        > "$fixture/bundle/end-commands.sh"

    # Exercise the macOS process reader when this fixture is run inside a Linux test container.
    sed 's/if \[ -d \/proc\/self \]; then/if false; then/g' \
        resources/terminal/lib/end-programs.sh > "$fixture/bundle/lib/end-programs.sh"
}

make_chats() {
    local number=1 chat count pid id logs
    while [ "$number" -le 482 ]; do
        chat=$(printf '%026d' "$number")
        set -- "$@" "$fixture/chats/$chat/commands" "$fixture/chats/$chat/processes"
        number=$((number + 1))
    done
    mkdir -p "$@"
    number=1
    while [ "$number" -le 482 ]; do
        chat=$(printf '%026d' "$number")
        count=1
        logs=36
        [ "$number" -gt 29 ] || logs=35
        while [ "$count" -le "$logs" ]; do
            : > "$fixture/chats/$chat/processes/$count.log"
            count=$((count + 1))
        done
        if [ "$number" -le 15 ]; then
            pid=$((400000 + number))
            id=$(printf '01%024d' "$number")
            : > "$fixture/chats/$chat/commands/$id"
            jq -cn --argjson pid "$pid" '{pid: $pid}' > "$fixture/chats/$chat/running.json"
            printf '%s 1 sh launcher.sh %s\n' "$pid" "$chat" >> "$fixture/ps.txt"
            printf '%s 1 journal-command-executor %s demo\n' "$((410000 + number))" "$id" >> "$fixture/ps.txt"
        fi
        number=$((number + 1))
    done
    touch -t 202001011200 "$fixture/chats"/*
}

make_counters() {
    local name path
    mkdir -p "$fixture/bin" "$fixture/tools"
    cat > "$fixture/count-tool" <<'TOOL'
#!/bin/sh
name=${0##*/}
printf '%s %s\n' "${SWEEP_PART:-round}" "$name" >> "$SWEEP_FIXTURE/launches"
case "$name" in
    ps)
        case "$1" in
            -xwwE)
                case "$3" in pid=,command=) exit 0 ;; esac
                printf '%s 1 sh end-commands.sh --check\n' "$SWEEP_PID"
                exec /bin/cat "$SWEEP_FIXTURE/ps.txt" ;;
            *) printf '%s 1 sh end-commands.sh --check\n' "$SWEEP_PID"
               exec /bin/cat "$SWEEP_FIXTURE/ps.txt" ;;
        esac ;;
    curl)
        # Only once agents were cleaned up does the journal name any.
        case "$*" in
            *runs=*) answer=ended ;;
            *chats=*) answer=chats ;;
            *running=* | *copies=*) answer=copies ;;
            *) answer=none ;;
        esac
        if [ -f "$SWEEP_FIXTURE/answer-$answer" ]; then exec /bin/cat "$SWEEP_FIXTURE/answer-$answer"; fi
        printf '{"ended":[],"idle":[],"idleTests":[],"copyRemovals":[],"copiesToRead":[],"doneChats":[]}\n' ;;
    docker)
        case "$1 $2" in
            "ps --all") [ ! -f "$SWEEP_FIXTURE/containers" ] || exec /bin/cat "$SWEEP_FIXTURE/containers" ;;
            "inspect --format") case "$3" in *Image*) echo sha256:image ;; *) echo true ;; esac ;;
            "image inspect") echo '1 0' ;;
        esac ;;
    sysctl) printf '{ %s.00 0.00 0.00 }\n8\n' "$SWEEP_LOAD" ;;
    *) exec "$SWEEP_FIXTURE/tools/$name" "$@" ;;
esac
TOOL
    chmod +x "$fixture/count-tool"
    for name in cat cmp curl cut date dirname docker du find getconf git grep head id jq ln ls mkdir mktemp mv paste \
            ps rm rmdir sed sh sleep sort stat sysctl tail touch tr wc; do
        case "$name" in curl|docker|ps|sysctl) ;;
            *) path=$(command -v "$name") || continue
               ln -s "$path" "$fixture/tools/$name" ;;
        esac
        ln -s "$fixture/count-tool" "$fixture/bin/$name"
    done
}

# Three agents that were cleaned up, each with a chat folder, a copy of the project and a running and a stopped container.
make_cleaned() {
    local number=1 run copy runs='' removals='' head
    git init -q "$fixture/project"
    git -C "$fixture/project" -c user.name=test -c user.email=test@journal commit -q --allow-empty -m start
    head=$(git -C "$fixture/project" rev-parse HEAD)
    while [ "$number" -le 3 ]; do
        run=$(printf '02%024d' "$number")
        mkdir -p "$fixture/chats/$run/processes"
        printf 'folder%s\n' "$number" > "$fixture/chats/$run/temporary"
        copy="$fixture/home/.local/share/journal/worktrees/journal-copy$number/project"
        git -C "$fixture/project" worktree add -q -b "journal/copy$number" "$copy"
        printf 'running|running%s|one-%s|%s|%s\n' "$number" "$number" "$copy" "$fixture/chats/$run" >> "$fixture/containers"
        printf 'exited|exited%s|two-%s|%s|%s\n' "$number" "$number" "$copy" "$fixture/chats/$run" >> "$fixture/containers"
        runs="$runs,\"$run\""
        removals="$removals,{\"branch\":\"journal/copy$number\",\"head\":\"$head\",\"files\":[],\"isForced\":false}"
        number=$((number + 1))
    done
    printf '{"ended":[%s]}\n' "${runs#,}" > "$fixture/answer-ended"
    printf '{"ended":[],"doneChats":[%s]}\n' "${runs#,}" > "$fixture/answer-chats"
    printf '{"ended":[],"copyRemovals":[%s]}\n' "${removals#,}" > "$fixture/answer-copies"
}

count_sweep() {
    local label=$1 base_path=$PATH
    : > "$fixture/launches"
    env "PATH=$fixture/bin:$base_path" "SWEEP_FIXTURE=$fixture" "SWEEP_LOAD=$2" "HOME=$fixture/home" \
        "JOURNAL_CONTEXT_FOLDER=$fixture/context" "JOURNAL_SERVER_FOLDER=$fixture/server" \
        "TMPDIR=$fixture" JOURNAL_TOKEN='' JOURNAL_TLS_PIN='' \
        /bin/sh "$fixture/bundle/end-commands.sh" --check "$fixture/chats" http://localhost
    jq -Rnc --arg label "$label" \
        'def counts($column): group_by(.[$column]) | map({(.[0][$column]): length}) | add;
         [inputs | split(" ")] | {round: $label, total: length, phases: counts(0), programs: counts(1)}' \
        < "$fixture/launches"
}

# How many folders of chats, and copies, of the cleaned up agents are left.
count_left() {
    local chats=0 copies=0 entry
    for entry in "$fixture/chats"/02*; do
        [ ! -d "$entry" ] || chats=$((chats + 1))
    done
    for entry in "$fixture/home/.local/share/journal/worktrees"/*/*; do
        [ ! -d "$entry" ] || copies=$((copies + 1))
    done
    printf '{"chatsLeft":%s,"copiesLeft":%s}\n' "$chats" "$copies"
}

main() {
    fixture=$(mktemp -d "${TMPDIR:-/tmp}/command-sweep.XXXXXX")
    trap 'rm -rf -- "$fixture"' 0
    make_bundle
    make_counters
    if [ "${1:-}" = cleaned ]; then
        mkdir -p "$fixture/chats"
        : > "$fixture/ps.txt"
        make_cleaned
        count_sweep cleaned 0
        count_left
        return
    fi
    make_chats
    count_sweep first 0
    touch -t 202001011200 "$fixture/chats/.commands-checked"
    count_sweep unchanged 0
    rm -f -- "$fixture/chats/.temporary-measured"
    touch -d '70 minutes ago' "$fixture/chats/.copies-checked"
    touch -t 202001011200 "$fixture/chats/.commands-checked"
    count_sweep busy 60
    rm -f -- "$fixture/chats/.copies-deferred"
    touch -t 202001011200 "$fixture/chats/.commands-checked" "$fixture/chats/.copies-checked"
    count_sweep waited 60
}

main "$@"
