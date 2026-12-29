#!/bin/sh
# Stands in for docker with containers. A program of exec runs as another user, apart from this client, so it goes on
# when the client is ended, as in a real container; it has only the variables exec names. While the file DOCKER_DOWN
# names is there no Docker answers, and while that of DOCKER_BLIND is, a shell in the container may not read what programs
# of others have in their environment. DOCKER_OWNER is the command that started the container of exec, when an agent did.
# The containers of run are files in DOCKER_CONTAINERS, with whether run waits for them. DOCKER_PROJECTS is a file with
# what docker prints of the containers of compose projects. The networks are lines in DOCKER_CONTAINERS.networks. The image
# of each container has no name, and those that were removed are lines in DOCKER_CONTAINERS.images.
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
            # The programs of the machine are in the list as well here; in a real container every mark can be read. The
            # client is none of them there, so the shell takes its place.
            script=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
            # The main program of the machine is one of root, which this shell may not look at.
            sed -e '$i\' -e 'reads_every_mark() { :; }; print_main_frame() { echo 1; }' \
                -e '$i\' -e 'print_given_names() { echo DOCKER_CONTAINERS; }' > "$script"
            exec 3< "$script"
            rm -- "$script"
            exec env -u JOURNAL_SEGMENT setpriv --reuid=65534 --clear-groups sh -s <&3 3<&-
        fi
        ended=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
        chmod 666 "$ended"
        # What leaves its parent at once is found by nobody who follows the client.
        (env -u JOURNAL_SEGMENT ${mark:+"$mark"} setpriv --reuid=65534 --clear-groups setsid \
            sh -c 'ended=$1; shift; "$@"; echo "$?" > "$ended"' sh "$ended" "$@" < /dev/null > /dev/null 2>&1 &)
        while [ ! -s "$ended" ]; do sleep 0.05; done
        exit "$(cat "$ended")"
        ;;
    run)
        labels=
        while :; do
            case "$1" in
                --label) labels="$labels$2
" ;;
                --cpu-shares | --oom-score-adj) ;;
                *) break ;;
            esac
            shift 2
        done
        id=$(printf '%s' "$*" | sha256sum | cut -d ' ' -f 1)
        [ "$1" = -d ] && is_attached=false || is_attached=true
        for name; do :; done
        printf 'state=running\nattached=%s\nname=%s\n%s' "$is_attached" "$name" "$labels" > "$DOCKER_CONTAINERS/$id"
        [ "$is_attached" = false ] || exec sleep 60
        ;;
    ps)
        is_all=no
        for word; do
            case "$word" in --all) is_all=yes ;; label=*) label=${word#label=} ;; esac
        done
        [ "$label" != com.docker.compose.project ] || { cat "$DOCKER_PROJECTS" 2> /dev/null; exit 0; }
        for file in "$DOCKER_CONTAINERS"/*; do
            grep -Eq "^$label(=|\$)" "$file" 2> /dev/null || continue
            if [ "$is_all" = yes ]; then
                printf '%s|%s|%s|%s|%s\n' "$(sed -n 's/^state=//p' "$file")" "${file##*/}" \
                    "$(sed -n 's/^name=//p' "$file")" "$(sed -n 's/^journal.folder=//p' "$file")" \
                    "$(sed -n 's/^journal.chat=//p' "$file")"
            elif grep -qx state=running "$file"; then
                printf '%s\n' "${file##*/}"
            fi
        done
        ;;
    inspect)
        for id; do :; done
        case "$*" in
            *'{{.Image}}'*) echo "image-$id" ;;
            *'{{.Id}}'*)
                file=$(grep -lx "name=$id" "$DOCKER_CONTAINERS"/* 2> /dev/null | head -n 1)
                [ -n "$file" ] || file=$(printf '%s' "$id" | sha256sum | cut -d ' ' -f 1)
                echo "${file##*/} ${DOCKER_OWNER:-<no value>}"
                ;;
            *) sed -n 's/^attached=//p' "$DOCKER_CONTAINERS/$id" ;;
        esac
        ;;
    stop)
        for id; do :; done
        sed -i 's/^state=.*/state=exited/' "$DOCKER_CONTAINERS/$id"
        ;;
    rm)
        for id; do :; done
        rm -- "${DOCKER_CONTAINERS:?}/${id:?}"
        ;;
    image)
        for id; do :; done
        case "$1" in
            inspect) echo '0 0' ;;
            rm) echo "$id" >> "$DOCKER_CONTAINERS.images" ;;
        esac
        ;;
    network)
        for name; do :; done
        case "$1" in
            create) printf '%s|%s\n' "$name" "${3#journal.folder=}" >> "$DOCKER_CONTAINERS.networks" ;;
            ls) cat "$DOCKER_CONTAINERS.networks" 2> /dev/null ;;
            rm) sed -i "/^$name|/d" "$DOCKER_CONTAINERS.networks" ;;
        esac
        ;;
esac
