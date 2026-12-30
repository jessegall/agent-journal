# Starts a service of the journal again once Docker gave up on it, after a failed start or a lack of memory, and writes
# what became of it for the journal's health. Reads the service report, after lock.sh:
#   . scripts/lib/stopped-services.sh

# A service is started at most this often within the window, and stays down after that.
MOST_STARTS=3
STARTS_WINDOW_SECONDS=600
# A service stands still this many reports in a row before anything is done.
REPORTS_BEFORE_START=2

# watch_stopped_services <folder> <reports folder> <start|report>: with report nothing is started, as in a cluster,
# where Kubernetes starts pods by itself and one down for the whole window did not come back. Does nothing while an
# update holds the services.
watch_stopped_services() {
    local folder=$1 updates=$2 mode=$3 kept=$1/.update/services given_up now service file
    [ ! -d "$folder/.update/lock" ] || ! lock_is_held "$folder/.update/lock" || return 0
    given_up=$(print_given_up "$updates/services")
    [ "$mode" != start ] || given_up=$(print_with_agent_docker "$updates/services" "$given_up")
    set -- "$kept"/*
    [ -n "$given_up" ] || [ -e "$1" ] || return 0
    read -r now < "$updates/reported" || return 0
    [ -d "$kept" ] || mkdir -p "$kept"
    for service in $given_up; do
        [ -e "$kept/$service" ] || printf '0 seen %s %s exit 0\n' "$now" "$now" > "$kept/$service"
    done
    : > "$updates/stopped-services.new"
    for file in "$kept"/*; do
        [ ! -e "$file" ] || follow_stopped_service "${file##*/}"
    done
    mv -f "$updates/stopped-services.new" "$updates/stopped-services"
}

# Prints each service with a container Docker gave up on, one word each: one stopped by hand has no failed start and
# ran out of no memory.
print_given_up() {
    local line tab found=' '
    tab=$(printf '\t')
    while IFS= read -r line; do
        case $line in
            *"$tab"memory"$tab"? | *"$tab"failed) ;;
            *) continue ;;
        esac
        # The fields are words of Docker's own.
        # shellcheck disable=SC2046
        set -- "$1" $(print_container "$line")
        case $3 in running | restarting | paused) continue ;; esac
        case $found in *" $2 "*) ;; *) found="$found$2 " ;; esac
    done < "$1"
    printf '%s\n' "${found# }"
}

# Prints the services given up on, with the Docker of agents added when it does not run, as when it was never made or
# was stopped: every journal needs it: print_with_agent_docker <report> <services>
print_with_agent_docker() {
    local line tab
    tab=$(printf '\t')
    while IFS= read -r line; do
        case $line in
            *"$tab"agent-docker"$tab"*"$tab"running"$tab"* | *"$tab"agent-docker"$tab"*"$tab"restarting"$tab"* | \
                *"$tab"agent-docker"$tab"*"$tab"paused"$tab"*)
                printf '%s\n' "$2"
                return
                ;;
        esac
    done < "$1"
    case " $2 " in
        *" agent-docker "*) printf '%s\n' "$2" ;;
        *) printf '%s\n' "${2:+$2 }agent-docker" ;;
    esac
}

# Prints the service, state, exit code and reason of one line of the report.
print_container() {
    local tab rest name state reason=exit
    tab=$(printf '\t')
    rest=${1#*"$tab"}
    name=${rest%%"$tab"*}
    rest=${rest#*"$tab"}
    rest=${rest#*"$tab"}
    state=${rest%%"$tab"*}
    rest=${1%"$tab"*}
    case ${rest##*"$tab"} in memory | disk) reason=${rest##*"$tab"} ;; esac
    rest=${rest%"$tab"*}
    printf '%s %s %s %s\n' "$name" "$state" "${rest##*"$tab"}" "$reason"
}

# Takes one service that stood still a step further; uses the variables of watch_stopped_services.
follow_stopped_service() {
    local service=$1 reports outcome since changed cause exit_code tries recent= try was found
    read -r reports outcome since changed cause exit_code tries < "$kept/$service" || return 0
    for try in $tries; do
        [ $((now - try)) -ge "$STARTS_WINDOW_SECONDS" ] || recent="$recent $try"
    done
    was=$outcome
    # The state of the service as a whole, then the exit code and reason of a container that does not run.
    # shellcheck disable=SC2046
    set -- $(print_service_state "$updates/services" "$service")
    found=$1
    case " $given_up " in
        *" $service "*)
            exit_code=$2 cause=$3
            reports=$((reports + 1))
            [ "$outcome" != back ] || outcome=seen
            if [ "$reports" -ge "$REPORTS_BEFORE_START" ] && [ "$outcome" != gave-up ]; then
                outcome=down
                if [ "$mode" = start ]; then
                    # The times are words of numbers.
                    # shellcheck disable=SC2086
                    set -- $recent
                    case $(print_start "$folder" "$service" "$#") in
                        started) recent="$recent $now" reports=0 ;;
                        unlisted) outcome=seen ;;
                        spent) outcome=gave-up ;;
                    esac
                elif [ $((now - since)) -ge "$STARTS_WINDOW_SECONDS" ]; then
                    outcome=gave-up
                fi
            fi
            ;;
        *)
            reports=0
            case $found:$outcome in
                running:down | running:gave-up) outcome=back ;;
                running:back)
                    if [ -z "$recent" ] && [ $((now - changed)) -ge "$STARTS_WINDOW_SECONDS" ]; then
                        rm -f -- "${kept:?}/${service:?}"
                        return
                    fi
                    ;;
                restarting:*) ;;
                # Never down long enough to count, or stopped by hand since.
                *)
                    rm -f -- "${kept:?}/${service:?}"
                    return
                    ;;
            esac
            ;;
    esac
    [ "$was" = "$outcome" ] || changed=$now
    printf '%s %s %s %s %s %s%s\n' "$reports" "$outcome" "$since" "$changed" "$cause" "$exit_code" "$recent" > "$kept/$service"
    [ "$outcome" = seen ] ||
        printf '%s\t%s\t%s\t%s\t%s\n' "$service" "$outcome" "$cause" "$exit_code" "$since" >> "$updates/stopped-services.new"
}

# Prints the state of the service, running only when all its containers run, then the exit code and reason of one that
# does not: print_service_state <report> <service>
print_service_state() {
    local line tab report=$1 service=$2 all=running code=0 reason=exit
    tab=$(printf '\t')
    while IFS= read -r line; do
        case $line in *"$tab$service$tab"*) ;; *) continue ;; esac
        # shellcheck disable=SC2046
        set -- $(print_container "$line")
        [ "$2" = running ] || all=$2 code=$3 reason=$4
    done < "$report"
    printf '%s %s %s\n' "$all" "$code" "$reason"
}

# Starts the service when its compose file has it on and it was not started too often, and prints which of those it
# was, unlisted for a service behind a profile or one the release dropped: print_start <folder> <service> <starts>
print_start() {
    local listed
    listed=$(cd "$1" && docker compose config --services 2> /dev/null) || return 0
    case "
$listed
" in *"
$2
"*) ;; *)
        printf 'unlisted\n'
        return
        ;;
    esac
    if [ "$3" -ge "$MOST_STARTS" ]; then
        printf 'spent\n'
        return
    fi
    # One that cannot start as it is, such as after the container whose network it shares was replaced, is made anew.
    (cd "$1" && { docker compose up -d --no-deps --no-recreate "$2" || docker compose up -d --no-deps "$2"; }) \
        > /dev/null 2>&1 < /dev/null || :
    printf 'started\n'
}
