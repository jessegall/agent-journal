# A short-lived container that checks a snapshot mounted read only at /snapshots with Code Commandments, built from one
# exact commit, in every language it reads. It has no network, and keeps only what it remembers of a project, in /cache.
FROM golang:1.25-alpine AS build

RUN apk add --no-cache git

WORKDIR /source
RUN git init --quiet . \
    && git fetch --quiet --depth 1 https://github.com/jessegall/code-commandments.git \
        9f8c1ab36489f9c937f6fa605d4e5b4a4e4deb5b \
    && git checkout --quiet FETCH_HEAD \
    && CGO_ENABLED=0 go build -trimpath -ldflags "-s -w -X main.version=8.25.0" -o /commandments ./cmd/commandments

# Debian, as the reader of C# needs the C library of Debian.
FROM php:8.5-cli

# Node reads Vue and TypeScript, and mypy reads Python, in the version the checker names.
COPY --from=build /source/bridge/mypy/requirements.txt /tmp/mypy.txt
RUN apt-get update \
    && apt-get install --yes --no-install-recommends nodejs python3 python3-venv \
    && rm -rf /var/lib/apt/lists/* \
    && python3 -m venv /opt/mypy \
    && /opt/mypy/bin/pip install --no-cache-dir --requirement /tmp/mypy.txt \
    && rm /tmp/mypy.txt

# The reader of C# comes with the release of the checker; its sum stands here, so another file is refused.
RUN set -eu; \
    machine=$(dpkg --print-architecture); \
    case $machine in \
        amd64) sum=aa844f5a9ec47c019c935513b1e6d2b05a175cdb288f9fb3bce521a9d96a340b ;; \
        arm64) sum=529cc148dedf3a0f55b12387f1c1e76318207008acf72b8c3862fa4fdf530716 ;; \
        *) echo "There is no reader of C# for $machine." >&2; exit 1 ;; \
    esac; \
    curl --fail --silent --show-error --location --output /usr/local/bin/roslyn-bridge \
        "https://github.com/jessegall/code-commandments/releases/download/v8.25.0/roslyn-bridge-linux-$machine"; \
    echo "$sum  /usr/local/bin/roslyn-bridge" | sha256sum --check --quiet; \
    chmod 0755 /usr/local/bin/roslyn-bridge

# The packages that come with Go, which the types of a Go project lean on.
COPY --from=build /usr/local/go/src /usr/local/go/src
COPY --from=build /commandments /usr/local/bin/commandments
COPY check.sh tool.sh unpack.php /opt/checker/
RUN chmod 0755 /opt/checker/check.sh /opt/checker/tool.sh && install -d -o 10001 -g 10001 /cache

ENV COMMANDMENTS_MYPY_PYTHON=/opt/mypy/bin/python \
    COMMANDMENTS_ROSLYN=/usr/local/bin/roslyn-bridge \
    DOTNET_SYSTEM_GLOBALIZATION_INVARIANT=1 \
    GOROOT=/usr/local/go

# The agents' own user, whose copy of the checkout it reads; its home is the scratch folder.
ENV HOME=/tmp
USER 10001:10001

ENTRYPOINT ["/opt/checker/check.sh"]
