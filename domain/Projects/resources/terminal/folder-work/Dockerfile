# The tools commands of agents find beside the project's folder; built on the user's own machine
FROM debian:stable-slim
RUN --mount=type=cache,target=/var/cache/apt --mount=type=cache,target=/var/lib/apt/lists \
    apt-get update && apt-get install -y --no-install-recommends ca-certificates git jq make nodejs npm php-cli \
    php-mbstring php-xml python3 ripgrep
