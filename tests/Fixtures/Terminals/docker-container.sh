#!/bin/sh
# Stands in for docker with containers. A program of exec runs as another user, apart from this client, so it goes on
# when the client is ended, as in a real container; it has only the variables exec names. While the file DOCKER_DOWN
# names is there no Docker answers, and while that of DOCKER_BLIND is, a shell in the container may not read what programs
# of others have in their environment. The containers of run are files in DOCKER_CONTAINERS, with whether run waits for
# them.
[ ! -e "${DOCKER_DOWN:-/nowhere}" ] || { echo 'failed to connect to the docker API' >&2; exit 1; }

way=$1
shift
case "$way" in
    exec)
        mark=
        while :; do
            case "$1" in
                -e) mark="$2=$(printenv "$2")"; shift 2 ;;
                -u) shift 2 ;;
                -*) shift ;;
                *) break ;;
            esac
        done
        [ "$1" != gone ] || { echo 'Error response from daemon: No such container: gone' >&2; exit 1; }
        shift
        if [ "$*" = 'sh -s' ]; then
            # The machine cannot read the marks of the container's programs, as root has no right to trace others here.
            [ ! -e "${DOCKER_BLIND:-/nowhere}" ] || exec env -u JOURNAL_SEGMENT sh -s
            # The programs of the machine are in the list as well here; in a real container every mark can be read.
            sed -e '$i\' -e 'reads_every_mark() { :; }' |
                env -u JOURNAL_SEGMENT setpriv --reuid=65534 --clear-groups sh -s
            exit
        fi
        ended=$(mktemp)
        chmod 666 "$ended"
        # What leaves its parent at once is found by nobody who follows the client.
        (env -u JOURNAL_SEGMENT ${mark:+"$mark"} setpriv --reuid=65534 --clear-groups setsid \
            sh -c 'ended=$1; shift; "$@"; echo "$?" > "$ended"' sh "$ended" "$@" < /dev/null > /dev/null 2>&1 &)
        while [ ! -s "$ended" ]; do sleep 0.05; done
        exit "$(cat "$ended")"
        ;;
    run)
        [ "$1" = --label ] && label=$2 && shift 2
        id=$(printf '%s' "$*" | sha256sum | cut -d ' ' -f 1)
        [ "$1" = -d ] && is_attached=false || is_attached=true
        printf '%s %s\n' "$label" "$is_attached" > "$DOCKER_CONTAINERS/$id"
        [ "$is_attached" = false ] || exec sleep 60
        ;;
    ps)
        for label in "$@"; do :; done
        cd "$DOCKER_CONTAINERS" && grep -l "^${label#label=} " ./* 2> /dev/null | cut -c 3-
        ;;
    inspect)
        for id in "$@"; do :; done
        cut -d ' ' -f 2 "$DOCKER_CONTAINERS/$id"
        ;;
    stop)
        for id in "$@"; do :; done
        rm -- "${DOCKER_CONTAINERS:?}/${id:?}"
        ;;
esac
