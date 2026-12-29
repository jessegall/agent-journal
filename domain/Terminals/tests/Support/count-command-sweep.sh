#!/bin/sh
# Counts the external programs a sweep starts for synthetic chat folders.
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
    curl) printf '{"ended":[],"idle":[],"idleTests":[],"copyRemovals":[],"copiesToRead":[],"doneChats":[]}\n' ;;
    docker) : ;;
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

main() {
    fixture=$(mktemp -d "${TMPDIR:-/tmp}/command-sweep.XXXXXX")
    trap 'rm -rf -- "$fixture"' 0
    make_bundle
    make_chats
    make_counters
    count_sweep first 0
    touch -t 202001011200 "$fixture/chats/.commands-checked"
    count_sweep unchanged 0
    rm -f -- "$fixture/chats/.copies-checked" "$fixture/chats/.temporary-measured"
    touch -t 202001011200 "$fixture/chats/.commands-checked"
    count_sweep busy 60
}

main "$@"
