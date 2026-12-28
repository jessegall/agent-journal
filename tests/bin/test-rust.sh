#!/bin/sh
# Checks and tests the Rust programs in a container without debug information.
# DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD point to a database migrated by PHP.
#   sh tests/bin/test-rust.sh [the network of the container]
set -eu

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
# The same program as in .docker/hooks/Dockerfile.
IMAGE=rust:1.99.1-bookworm

main() {
    docker run --rm --name "journal-rust-test-$$" --network "${1:-host}" \
        --env DB_HOST --env DB_PORT --env DB_DATABASE --env DB_USERNAME --env DB_PASSWORD \
        --env JOURNAL_APP_ADDRESS=http://nobody.invalid --env CARGO_TARGET_DIR=/target \
        --env CARGO_BUILD_JOBS=4 --env CARGO_PROFILE_DEV_DEBUG=0 \
        --volume "$ROOT:/journal:ro" --volume journal-rust-registry:/usr/local/cargo/registry \
        --volume journal-rust-target:/target --workdir /journal/rust "$IMAGE" sh -euc '
            rustup component add clippy rustfmt
            cc -O2 -Wall -Wextra -Werror hooks/watch-terminal-work.c -o /usr/local/bin/watch-terminal-work
            echo "== form"; cargo fmt --all --check
            echo "== lint"; cargo clippy --locked --workspace --all-targets -- --deny warnings
            echo "== tests"; cargo test --locked --workspace -- --include-ignored'
}

main "$@"
