#!/bin/sh
# Measures the service at the durable halfway point of recorded answers.
set -eu

main() {
    local checkout
    checkout=$(cd "$(dirname "$0")/../.." && pwd)
    docker run --rm \
        -v "$checkout:/journal:ro" \
        -w /journal/rust \
        rust:1.99.1-bookworm \
        sh -c '
            set -e
            CARGO_TARGET_DIR=/tmp/message-center-target cargo build --locked --release --bins -p message-center
            exec /tmp/message-center-target/release/measure /journal/tests/Recordings/Drivers
        '
}

main "$@"
