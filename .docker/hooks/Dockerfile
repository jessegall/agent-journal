# syntax=docker/dockerfile:1.20

# The program that answers the hooks around the tools of agents (rust/hooks), and nothing else: no shell script, no PHP and
# no tools of the journal. It is compiled here, so nobody needs Rust on their computer; a change of PHP or of a page
# compiles nothing, as only the folder rust and the files it reads from the journal are copied.
FROM rust:1.99.1-slim-bookworm@sha256:f2c004e3d2d8b547e8cf7ffbc29205385f4e71d23e53e4e383065db5e9f822cd AS build

WORKDIR /journal/rust

COPY rust ./
COPY resources/shell/classification-rules.json /journal/resources/shell/
COPY resources/hooks/tools.json /journal/resources/hooks/
RUN --mount=type=cache,target=/usr/local/cargo/registry,sharing=locked --mount=type=cache,target=/target,sharing=locked \
    CARGO_TARGET_DIR=/target cargo build --release --locked --package hooks \
    && mkdir -p /out && cp /target/release/hooks /out/hooks

FROM debian:bookworm-slim

# The HTTP client that asks the program for its health starts only with a list of certificates.
COPY --from=build /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/
COPY --from=build /out/hooks /usr/local/bin/hooks

# A user of its own without a home: the program writes no file.
USER 65534:65534
WORKDIR /
CMD ["hooks"]
