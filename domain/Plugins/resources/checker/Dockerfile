# A short-lived container that checks the changed PHP files of a snapshot mounted read only at /snapshots with the
# source-only check of Code Commandments, built from one exact commit. It runs nothing the snapshot holds.
FROM golang:1.25-alpine AS build

RUN apk add --no-cache git

WORKDIR /source
RUN git init --quiet . \
    && git fetch --quiet --depth 1 https://github.com/jessegall/code-commandments.git \
        936bf6ff2ea0ca2abd89a248a45d085d3cab8c4b \
    && git checkout --quiet FETCH_HEAD \
    && CGO_ENABLED=0 go build -trimpath -ldflags "-s -w -X main.version=8.24.0" -o /commandments ./cmd/commandments

FROM php:8.5-cli-alpine

COPY --from=build /commandments /usr/local/bin/commandments
COPY check.sh tool.sh unpack.php /opt/checker/
RUN chmod 0755 /opt/checker/check.sh /opt/checker/tool.sh

# The agents' own user, whose copy of the checkout it reads; its home is the scratch folder.
ENV HOME=/tmp
USER 10001:10001

ENTRYPOINT ["/opt/checker/check.sh"]
