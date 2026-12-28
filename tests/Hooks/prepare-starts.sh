#!/bin/sh
# Readies a trial journal for the starts of a recording, in the images of the agents that lie in its own Docker:
#   prepare-starts.sh <folder of the trial journal> <name of its containers> <recording>
set -eu

HERE=$(cd "$(dirname "$0")" && pwd)

main() {
    local context tag real id
    context=$1/storage/played-image
    write_agents "$3" "$context/agents"
    cp "$HERE/played-driver.mjs" "$context/"
    cp "$HERE/Played.Dockerfile" "$context/Dockerfile"
    # An agent plays in the image it ran on; those under it stay as they are. The real image keeps a name of its own, so
    # each play starts from it.
    in_agent_docker "$2" docker images --format '{{.Repository}}:{{.Tag}}' journal-image | while read -r tag; do
        real=journal-real:${tag#journal-image:}
        in_agent_docker "$2" docker image inspect "$real" > /dev/null 2>&1 < /dev/null ||
            in_agent_docker "$2" docker tag "$tag" "$real" < /dev/null
        id=$(in_agent_docker "$2" docker image inspect --format '{{.Id}}' "$real" < /dev/null)
        ! jq --exit-status --arg id "$id" '.starts.images | index($id)' "$3" > /dev/null || {
            tar -C "$context" -cf - . |
                in_agent_docker "$2" docker build --quiet --build-arg "REAL=$real" --tag "$tag" - > /dev/null
            id=$(in_agent_docker "$2" docker image inspect --format '{{.Id}}' "$tag" < /dev/null)
        }
        echo "$tag $id"
    done > "$1/storage/played-images"
    # What the real journal keeps of the images for its own small jobs, as none can be built here without a network.
    [ ! -f "$HERE/image-notes.json" ] || cp "$HERE/image-notes.json" "$1/storage/"
    in_agent_docker "$2" sh -c 'docker volume ls --quiet | xargs -r docker volume inspect --format "{{.Name}} {{.CreatedAt}}"' \
        < /dev/null > "$1/storage/agent-volumes"
    docker exec "$2-app-1" php tests/Hooks/prepare-starts.php storage/played-images storage/image-notes.json storage/agent-volumes
}

# What each agent in a container did, in a file of its own: write_agents <recording> <folder>
write_agents() {
    local actor
    mkdir -p "$2"
    for actor in $(jq -r '.starts.agents[] | select(.isInContainer).actor' "$1"); do
        jq --compact-output --arg actor "$actor" '{
            hooks: (.agents[] | select(.actor == $actor).hooks | map({event, payload})),
            words: [.starts.agents[] | select(.actor == $actor).words[]?]
        }' "$1" > "$2/$actor.json"
    done
}

in_agent_docker() {
    local name=$1
    shift
    docker exec -i "$name-agent-docker-1" "$@"
}

main "$@"
