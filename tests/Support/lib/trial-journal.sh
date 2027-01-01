# What the trials in real Docker share (tests/Sharing/try-link.sh, tests/Play/try-play.sh). They set PREFIX and `work`
# before they call these.

POSTGRES=postgres:18-alpine
REDIS=redis:8-alpine

# Prints the folder with the files to try: a folder as it stands, or a commit of the repository the script stands in.
take_source() {
    local from=$1 here=$2
    if [ -d "$from" ]; then
        (CDPATH='' cd -- "$from" && pwd)
        return
    fi
    mkdir -p "$work/source"
    git -C "$here" archive --format=tar "$from" > "$work/source.tar"
    tar -xf "$work/source.tar" -C "$work/source"
    printf '%s\n' "$work/source"
}

start_data() {
    docker run -d --name "${PREFIX}postgres" --network "${PREFIX}net" --network-alias postgres \
        -e POSTGRES_DB=journal -e POSTGRES_USER=journal -e "POSTGRES_PASSWORD=$(cat "$work/database-password")" \
        "$POSTGRES" > /dev/null
    docker run -d --name "${PREFIX}redis" --network "${PREFIX}net" --network-alias redis "$REDIS" > /dev/null
}

wait_for_database() {
    docker run --rm --name "${PREFIX}wait" --network "${PREFIX}net" "$POSTGRES" \
        sh -c 'until pg_isready -q -h postgres -U journal -d journal; do sleep 1; done'
}

# 32 random bytes in 43 characters, as a link's secret has them: the viewer takes no other last character.
random_words() {
    head -c 32 /dev/urandom | base64 | tr '+/' '-_' | tr -d '=\n'
}
