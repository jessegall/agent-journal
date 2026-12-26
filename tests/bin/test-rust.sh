#!/bin/sh
# Checks the form and the lint of the programs in rust/ and runs their tests, in a container, so nobody needs Rust on
# their computer. Four files at a time and without debug information, as putting the tests together takes much memory. The
# tests write in a database whose tables PHP made with the key below:
#   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD say where it is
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
            echo "== form"; cargo fmt --all --check
            echo "== lint"; cargo clippy --locked --workspace --all-targets -- --deny warnings
            echo "== tests"; cargo test --locked --workspace -- --include-ignored'
}

main "$@"
