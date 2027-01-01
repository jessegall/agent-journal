#!/bin/sh
# Takes a real screenshot through the gate and checks the browser's direct network access.
set -eu

cleanup() {
    docker rm -f "$gate" "$origin" >/dev/null 2>&1 || :
    docker volume rm "$volume" >/dev/null 2>&1 || :
    rm -rf "$work"
}

main() {
    local image address answer ip
    image="$1"
    work=$(mktemp -d "${TMPDIR:-/tmp}/screenshot-isolation.XXXXXX")
    volume="${work##*/}"
    origin="$volume-origin"
    gate="$volume-gate"
    trap cleanup EXIT

    mkdir "$work/in" "$work/gate" "$work/site"
    chmod 755 "$work" "$work/in" "$work/site"
    chmod 777 "$work/gate"
    printf '%s\n' '<h1 id="proof">Screenshot through the gate</h1>' > "$work/site/index.html"
    address=http://127.0.0.1:8080
    jq -n --arg address "$address" '{
        loadSeconds: 6, heightLimit: 4000, sideLimit: 1920,
        shots: [{address: $address, width: 640, height: 480, isDark: false, element: "#proof"}]
    }' > "$work/in/job.json"

    docker volume create --opt type=none --opt o=bind --opt device="$work" "$volume"
    docker run -d --name "$origin" \
        --mount "type=volume,source=$volume,volume-subpath=site,target=/site,readonly" \
        --entrypoint /usr/bin/php "$image" -n -S 0.0.0.0:8080 -t /site
    ip=$(docker inspect --format '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "$origin")
    test -n "$ip"

    docker run -d --name "$gate" --network "container:$origin" --cap-drop ALL \
        --read-only --security-opt no-new-privileges \
        --mount "type=volume,source=$volume,volume-subpath=in,target=/in,readonly" \
        --mount "type=volume,source=$volume,volume-subpath=gate,target=/gate" \
        --entrypoint /usr/bin/php "$image" -n /opt/screenshots/gate.php /in/job.json /gate/proxy.sock

    docker run --rm --network none --cap-drop ALL --read-only --security-opt no-new-privileges \
        --entrypoint /usr/bin/php "$image" -n -r '
            foreach (["127.0.0.1", $argv[1]] as $host) {
                if (@stream_socket_client("tcp://{$host}:8080", $code, $message, 1) !== false) {
                    fwrite(STDERR, "The browser reached the origin directly.\n");
                    exit(1);
                }
            }
        ' "$ip"
    printf '%s\n' 'The offline container could not connect to either origin address.'

    answer=$(docker run --rm --network none --cap-drop ALL --read-only --security-opt no-new-privileges \
        --tmpfs /tmp:rw,nosuid,nodev,size=128m --memory 768m --memory-swap 768m --cpus 1 --env HOME=/tmp \
        --mount "type=volume,source=$volume,volume-subpath=in,target=/in,readonly" \
        --mount "type=volume,source=$volume,volume-subpath=gate,target=/gate,readonly" "$image")
    printf '%s\n' "$answer" | jq -e '(.report.status == 200 and .report.isElementMissing == false
        and (.png | startswith("iVBORw0KGgo")))' >/dev/null
    printf '%s\n' 'Chromium captured the selected element through the gate.'
}

main "$@"
