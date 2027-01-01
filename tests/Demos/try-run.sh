#!/bin/sh
# Starts a demo through a trial journal itself, in its agents' Docker, and checks what runs there. Run it in the folder
# of that journal's compose.yaml: try-run.sh [folder of an app] [keep]. Without a folder it tries a small shop; with
# keep the demo stays, for a try in a browser. Never point it at a journal that is in use.
set -eu

IMAGE=node:24-bookworm-slim@sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202
work=''

main() {
    local folder=${1:-} keep=${2:-} project store commit demo slug
    work=$(mktemp -d "${TMPDIR:-/tmp}/demo-trial.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    copy_steps
    write_app "$folder"
    make_project > "$work/project"
    read -r project store < "$work/project"
    commit=$(push_app "$store")
    wait_for image '' installed
    run_step start "$project" "$commit" > "$work/demo"
    read -r demo slug < "$work/demo"
    wait_for state "$demo" 'idle '
    check_containers "$demo"
    check_page "$demo"
    printf 'open it at /demos/%s/open\n' "$slug"
    [ "$keep" = keep ] || check_end "$demo"
    [ ! -e "$work/failed" ]
}

copy_steps() {
    docker compose cp "$(dirname -- "$0")/try-run.php" app:/tmp/try-run.php
}

run_step() {
    docker compose exec -T app php /tmp/try-run.php "$@"
}

in_agents_docker() {
    docker compose exec -T agent-docker docker "$@"
}

# The app to try: the folder given, else a shop that sets a cookie and takes a form.
write_app() {
    local folder=$1
    mkdir "$work/app"
    if [ -n "$folder" ]; then
        cp -R "$folder/." "$work/app/"
        return
    fi
    printf 'FROM %s\nCOPY . /app\nCMD ["node", "/app/shop.js"]\n' "$IMAGE" > "$work/app/Dockerfile"
    cat > "$work/app/shop.js" <<'SHOP'
const http = require('http');
const orders = [];
http.createServer((request, response) => {
    let body = '';
    request.on('data', (piece) => { body += piece; });
    request.on('end', () => {
        if (request.method === 'POST') orders.push(new URLSearchParams(body).get('item'));
        response.writeHead(200, { 'content-type': 'text/html', 'set-cookie': 'basket=1; Path=/' });
        response.end('<p>Pear 2 euro, orders: ' + orders.join(',') + '</p>'
            + '<form method="post"><button name="item" value="pear">Order</button></form>');
    });
}).listen(8080, '127.0.0.1');
SHOP
}

make_project() {
    run_step project
}

# Commits the app and puts it in the project's Git store, then prints the commit.
push_app() {
    local store=$1 git
    git="git -C $work/app -c user.name=Trial -c user.email=trial@localhost -c core.hooksPath=/dev/null"
    $git init -q .
    $git add -A
    $git commit -qm trial
    git clone -q --bare "$work/app" "$work/store.git"
    chmod -R a+rwX "$work/store.git"
    docker compose cp "$work/store.git/." "app:$store"
    $git rev-parse HEAD
}

# Asks a step again until it prints the wanted words, two seconds apart, for at most two minutes.
wait_for() {
    local step=$1 value=$2 wanted=$3 got='' tries=0
    while [ "$tries" -lt 60 ]; do
        got=$(run_step "$step" "$value")
        [ "$got" != "$wanted" ] || return 0
        case "$got" in failed*) break ;; esac
        tries=$((tries + 1))
        sleep 2
    done
    printf 'no   %s stayed: %s\n' "$step" "$got"
    exit 1
}

report_check() {
    local label=$1 expected=$2 got=$3
    case "$got" in
        "$expected") printf 'yes  %s: %s\n' "$label" "$got" ;;
        *)
            printf 'no   %s: %s (expected %s)\n' "$label" "$got" "$expected"
            : > "$work/failed"
            ;;
    esac
}

# What the agents' Docker holds of the two containers of the first run.
check_containers() {
    local app="journal-demo-app-$1-1" relay="journal-demo-relay-$1-1"
    report_check 'the app has no network, rights or disk to write' 'none true [ALL] 10001:10001' \
        "$(in_agents_docker inspect -f \
            '{{.HostConfig.NetworkMode}} {{.HostConfig.ReadonlyRootfs}} {{.HostConfig.CapDrop}} {{.Config.User}}' "$app")"
    report_check 'the app keeps its limits, without swap' '500000000 536870912 536870912 256' \
        "$(in_agents_docker inspect -f \
            '{{.HostConfig.NanoCpus}} {{.HostConfig.Memory}} {{.HostConfig.MemorySwap}} {{.HostConfig.PidsLimit}}' "$app")"
    report_check 'the machine holds the swap limit' 0 \
        "$(in_agents_docker exec "$app" cat /sys/fs/cgroup/memory.swap.max)"
    report_check 'the relay runs' true "$(in_agents_docker inspect -f '{{.State.Running}}' "$relay")"
}

check_page() {
    local page
    page=$(run_step page "$1")
    case "$page" in
        *'Pear 2 euro'* | *'<'*) printf 'yes  the journal reaches the app over its socket\n' ;;
        *) report_check 'the journal reaches the app over its socket' 'a page' "$page" ;;
    esac
}

# Stop and Delete through the journal leave no container behind.
check_end() {
    local demo=$1
    run_step stop "$demo"
    wait_for_no_container "$demo"
    run_step delete "$demo"
}

wait_for_no_container() {
    local demo=$1 left='' tries=0
    while [ "$tries" -lt 30 ]; do
        left=$(in_agents_docker ps -a --filter "name=journal-demo-app-$demo" --filter "name=journal-demo-relay-$demo" \
            --format '{{.Names}}')
        [ -n "$left" ] || break
        tries=$((tries + 1))
        sleep 2
    done
    report_check 'stop leaves no container' '' "$left"
}

finish_run() {
    local status=$?
    trap - EXIT
    rm -rf -- "$work"
    exit "$status"
}

main "$@"
