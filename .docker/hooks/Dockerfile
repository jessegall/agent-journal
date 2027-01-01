# The programs of the journal in Rust, and nothing else: hooks answers the hooks around the tools of agents (rust/hooks),
# file-edits works out what agents changed in files (rust/file-edits), connections holds the connections of the
# machines (rust/connections), and demos shows running demos at addresses of their own (rust/demos). No shell script,
# no PHP and no tools of the journal. It is compiled here, so nobody needs Rust on their computer; a change of PHP or of
# a page compiles nothing, and each build copies only the crates it needs and the files they read from the journal
# (tests/Install/RustImageCratesTest.php).
FROM rust:1.99.1-slim-bookworm@sha256:f2c004e3d2d8b547e8cf7ffbc29205385f4e71d23e53e4e383065db5e9f822cd AS workspace

WORKDIR /journal/rust

# Cargo reads the manifest of every member before it builds one.
COPY rust/Cargo.toml rust/Cargo.lock ./
# What compiles into each program the digest of its sources, which an update compares (scripts/lib/program-sources.sh).
COPY rust/sources.rs rust/sources.sh rust/sources_build.rs ./
COPY rust/artifact-viewer/Cargo.toml artifact-viewer/
COPY rust/connections/Cargo.toml connections/
COPY rust/demos/Cargo.toml demos/
COPY rust/file-edits/Cargo.toml file-edits/
COPY rust/files/Cargo.toml files/
COPY rust/hooks/Cargo.toml hooks/
COPY rust/machine/Cargo.toml machine/
COPY rust/message-center/Cargo.toml message-center/
COPY rust/paths/Cargo.toml paths/
COPY rust/seal/Cargo.toml seal/
COPY rust/service/Cargo.toml service/
COPY rust/shell/Cargo.toml shell/
COPY rust/socket/Cargo.toml socket/
COPY rust/wire/Cargo.toml wire/

# The crates of crates.io, fetched alone, so the builds need no network. The stand-in sources are taken away again.
FROM workspace AS crates
RUN for manifest in */Cargo.toml; do crate=${manifest%/Cargo.toml}; [ -d "$crate/src" ] || { mkdir "$crate/src" \
        && touch "$crate/src/lib.rs" && echo 'fn main() {}' > "$crate/src/main.rs"; } || exit 1; done \
    && cargo fetch --locked && rm -rf -- */src

# The crates of these programs and no other, so a change of another crate leaves their build as it is.
FROM crates AS source
COPY rust/connections connections/
COPY rust/demos demos/
COPY rust/file-edits file-edits/
COPY rust/files files/
COPY rust/hooks hooks/
COPY rust/paths paths/
COPY rust/seal seal/
COPY rust/service service/
COPY rust/shell shell/
COPY rust/socket socket/
COPY rust/wire wire/
COPY resources/shell/classification-rules.json /journal/resources/shell/
COPY resources/hooks/tools.json resources/hooks/reading-tools.json /journal/resources/hooks/
COPY resources/machines /journal/resources/machines/

FROM source AS build
# The jobs cargo runs at once, on a machine that has to keep processors and memory for what runs on it.
# Cargo keeps a crate it compiled before when its files are older than that build. The files of a release carry the time
# of their commit, so each build gives them the time of now: only our own crates are compiled again.
ARG BUILD_JOBS=""
RUN --network=none --mount=type=cache,target=/target,sharing=locked \
    for manifest in */Cargo.toml; do crate=${manifest%/Cargo.toml}; [ -d "$crate/src" ] || { mkdir "$crate/src" \
        && touch "$crate/src/lib.rs" && echo 'fn main() {}' > "$crate/src/main.rs"; } || exit 1; done \
    && find /journal -type f -exec touch {} + \
    && CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --frozen --package hooks --package file-edits --package connections \
        --package demos \
    && mkdir -p /out && cp /target/release/hooks /target/release/file-edits /target/release/connections /target/release/demos /out/ \
    && RUSTFLAGS="-C target-feature=+crt-static" CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --frozen --package files --target "$(rustc --print host-tuple)" \
    && cp "/target/$(rustc --print host-tuple)/release/journal-files" /out/ \
    && cc -O2 -Wall -Wextra -Werror hooks/watch-terminal-work.c -o /out/watch-terminal-work

FROM crates AS viewer-build
COPY rust/artifact-viewer artifact-viewer/
ARG BUILD_JOBS=""
RUN --network=none --mount=type=cache,target=/target,sharing=locked \
    for manifest in */Cargo.toml; do crate=${manifest%/Cargo.toml}; [ -d "$crate/src" ] || { mkdir "$crate/src" \
        && touch "$crate/src/lib.rs" && echo 'fn main() {}' > "$crate/src/main.rs"; } || exit 1; done \
    && find /journal -type f -exec touch {} + \
    && CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --frozen --package artifact-viewer \
    && cp /target/release/artifact-viewer /target/release/guest-chat /

FROM crates AS message-center-build
COPY rust/message-center message-center/
ARG BUILD_JOBS=""
RUN --network=none --mount=type=cache,target=/target,sharing=locked \
    for manifest in */Cargo.toml; do crate=${manifest%/Cargo.toml}; [ -d "$crate/src" ] || { mkdir "$crate/src" \
        && touch "$crate/src/lib.rs" && echo 'fn main() {}' > "$crate/src/main.rs"; } || exit 1; done \
    && find /journal -type f -exec touch {} + \
    && CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --frozen --package message-center \
    && cp /target/release/message-center /message-center

FROM debian:bookworm-slim@sha256:8fc23199a66929a35c183c2592c022cd5a99f07fd512fc0e1b9cee4b7329fe2c AS message-center
COPY --from=message-center-build /message-center /usr/local/bin/
RUN install -d -o 65534 -g 65534 -m 0700 /data
USER 65534:65534
WORKDIR /
HEALTHCHECK --interval=30s --timeout=5s --retries=3 CMD ["message-center", "up"]
ENTRYPOINT ["message-center"]
CMD ["serve"]

FROM debian:bookworm-slim@sha256:8fc23199a66929a35c183c2592c022cd5a99f07fd512fc0e1b9cee4b7329fe2c AS artifact-viewer

COPY --from=viewer-build /artifact-viewer /guest-chat /usr/local/bin/
RUN install -d -o 65534 -g 65534 /run/artifact-viewer /run/guest-chat /data \
    && printf '%s\n' '{}' > /data/totals \
    && chown 65534:65534 /data/totals
USER 65534:65534
WORKDIR /
ENTRYPOINT ["artifact-viewer"]

FROM debian:bookworm-slim@sha256:8fc23199a66929a35c183c2592c022cd5a99f07fd512fc0e1b9cee4b7329fe2c AS programs

# The HTTP client that asks the program for its health starts only with a list of certificates.
COPY --from=build /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/
COPY --from=build /out/hooks /out/file-edits /out/connections /out/demos /usr/local/bin/
# Given to PHP, which starts it in the Docker of the agents: it runs there without any library.
COPY --from=build /out/journal-files /usr/local/lib/journal-files
COPY --from=build /out/watch-terminal-work /usr/local/bin/watch-terminal-work

# The one folder a program writes, so that a new volume there belongs to its user.
RUN install -d -o 65534 -g 65534 /data

# A user of its own without a home: the programs write nothing else.
USER 65534:65534
WORKDIR /
CMD ["hooks"]
