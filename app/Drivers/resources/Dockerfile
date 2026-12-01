# The base of every agent image: what each agent needs. A driver's own Dockerfile steps go in at the driver marker.
FROM debian:bookworm-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends bash ca-certificates curl git jq \
    && rm -rf /var/lib/apt/lists/*
RUN useradd --create-home --uid 10001 agent
# Every driver's hooks run this script, which relays them to the journal.
COPY journal-hook.sh /usr/local/bin/journal-hook
RUN chmod 0755 /usr/local/bin/journal-hook

# driver

USER agent
WORKDIR /home/agent
