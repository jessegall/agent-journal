# A short-lived container that checks a snapshot mounted read only at /snapshots with Code Commandments, built from one
# exact commit, in every language it reads. It has no network, and keeps only what it remembers of a project, in /cache,
# and what a plugin keeps in it, in /data.
FROM golang:1.25-alpine AS build

RUN apk add --no-cache git

WORKDIR /source
RUN git init --quiet . \
    && git fetch --quiet --depth 1 https://github.com/jessegall/code-commandments.git \
        9b6190ffe4d7c9619ef6f2950cd0730650b31c42 \
    && git checkout --quiet FETCH_HEAD \
    && CGO_ENABLED=0 go build -trimpath -ldflags "-s -w -X main.version=8.31.0" -o /commandments ./cmd/commandments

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
        amd64) sum=f7ae08a80cfe0e876240d8db34f3bce34c9d2b6b862719a2ca015d4603de82a0 ;; \
        arm64) sum=0fb4042a34912284fa65fca85277c107abf7c07d16bfc5a8dc936457c9e58e0c ;; \
        *) echo "There is no reader of C# for $machine." >&2; exit 1 ;; \
    esac; \
    curl --fail --silent --show-error --location --output /usr/local/bin/roslyn-bridge \
        "https://github.com/jessegall/code-commandments/releases/download/v8.31.0/roslyn-bridge-linux-$machine"; \
    echo "$sum  /usr/local/bin/roslyn-bridge" | sha256sum --check --quiet; \
    chmod 0755 /usr/local/bin/roslyn-bridge

# The packages that come with Go, which the types of a Go project lean on.
COPY --from=build /usr/local/go/src /usr/local/go/src
COPY --from=build /commandments /usr/local/bin/commandments
COPY check.sh tool.sh unpack.php /opt/checker/
COPY lib /opt/checker/lib
RUN chmod 0755 /opt/checker/check.sh /opt/checker/tool.sh && install -d -o 10001 -g 10001 /cache /data

# What it remembers of a project is dropped only after 30 days without a scan that used it.
ENV COMMANDMENTS_CACHE_HOURS=720 \
    COMMANDMENTS_MYPY_PYTHON=/opt/mypy/bin/python \
    COMMANDMENTS_ROSLYN=/usr/local/bin/roslyn-bridge \
    DOTNET_SYSTEM_GLOBALIZATION_INVARIANT=1 \
    GOROOT=/usr/local/go

# The agents' own user, whose copy of the checkout it reads; its home is the scratch folder.
ENV HOME=/tmp
USER 10001:10001

ENTRYPOINT ["/opt/checker/check.sh"]
