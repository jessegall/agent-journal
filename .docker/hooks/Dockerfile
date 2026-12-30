# syntax=docker/dockerfile:1.20

# The programs of the journal in Rust, and nothing else: hooks answers the hooks around the tools of agents (rust/hooks),
# file-edits works out what agents changed in files (rust/file-edits), and connections holds the connections of the
# machines (rust/connections). No shell script, no PHP and no tools of the journal. It is compiled here, so nobody needs
# Rust on their computer; a change of PHP or of a page compiles nothing, as only the folder rust and the files it reads
# from the journal are copied.
FROM rust:1.99.1-slim-bookworm@sha256:f2c004e3d2d8b547e8cf7ffbc29205385f4e71d23e53e4e383065db5e9f822cd AS source

WORKDIR /journal/rust

COPY rust ./
COPY resources/shell/classification-rules.json /journal/resources/shell/
COPY resources/hooks/tools.json /journal/resources/hooks/
COPY resources/machines /journal/resources/machines/

FROM source AS build
# The jobs cargo runs at once, on a machine that has to keep processors and memory for what runs on it.
ARG BUILD_JOBS=""
RUN --mount=type=cache,target=/usr/local/cargo/registry,sharing=locked --mount=type=cache,target=/target,sharing=locked \
    CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --locked --package hooks --package file-edits --package connections \
    && mkdir -p /out && cp /target/release/hooks /target/release/file-edits /target/release/connections /out/ \
    && cc -O2 -Wall -Wextra -Werror hooks/watch-terminal-work.c -o /out/watch-terminal-work

FROM source AS viewer-build
ARG BUILD_JOBS=""
RUN --mount=type=cache,target=/usr/local/cargo/registry,sharing=locked --mount=type=cache,target=/target,sharing=locked \
    CARGO_TARGET_DIR=/target cargo build ${BUILD_JOBS:+--jobs "$BUILD_JOBS"} --release --locked --package artifact-viewer \
    && cp /target/release/artifact-viewer /artifact-viewer

FROM debian:bookworm-slim AS artifact-viewer

COPY --from=viewer-build /artifact-viewer /usr/local/bin/
RUN install -d -o 65534 -g 65534 /run/artifact-viewer /data \
    && printf '%s\n' '{}' > /data/totals \
    && chown 65534:65534 /data/totals
USER 65534:65534
WORKDIR /
ENTRYPOINT ["artifact-viewer"]

FROM debian:bookworm-slim AS programs

# The HTTP client that asks the program for its health starts only with a list of certificates.
COPY --from=build /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/
COPY --from=build /out/hooks /out/file-edits /out/connections /usr/local/bin/
COPY --from=build /out/watch-terminal-work /usr/local/bin/watch-terminal-work

# The one folder a program writes, so that a new volume there belongs to its user.
RUN install -d -o 65534 -g 65534 /data

# A user of its own without a home: the programs write nothing else.
USER 65534:65534
WORKDIR /
CMD ["hooks"]
