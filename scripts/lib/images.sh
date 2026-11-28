#!/bin/sh
# Shared by the image scripts: the archived images and their record in docs/accounts/docker-images.json.
#   . scripts/lib/images.sh

# The driver's pinned build, from its image folder: the one place a driver's version is written.
read_driver_version() {
    tr -d '[:space:]' < ".docker/drivers/$1/VERSION"
}

# An image is pinned by its config digest, the id a loaded image keeps: read_archive_digest images/agent-linux-arm64.tar
read_archive_digest() {
    tar -xOf "$1" manifest.json | python3 .docker/helper/image-id.py
}

# A reset or checkout can drop the record's uncommitted rows while the archive stays.
is_archive_recorded() {
    grep -q "\"$(read_archive_digest "$1")\"" docs/accounts/docker-images.json
}

# Records an archive's image under its name and architecture: record_archive <archive> agent linux/arm64
record_archive() {
    python3 .docker/helper/record-image.py docs/accounts/docker-images.json "$2" "$3" \
        "$(read_archive_digest "$1")" "$(read_driver_version claude-code)" "$(read_driver_version codex)"
}
