# The base of every agent image: what each agent needs. A driver's own Dockerfile steps go in at the driver marker.
FROM debian:bookworm-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends bash ca-certificates coreutils curl git jq util-linux \
    && rm -rf /var/lib/apt/lists/*
RUN useradd --create-home --uid 10001 agent
# Every driver's hooks run this script, which relays them to the journal.
COPY journal-hook.sh /usr/local/bin/journal-hook
RUN chmod 0755 /usr/local/bin/journal-hook

# driver

# The part controller and its child, root-owned in a folder the agent cannot change, run every supervised command.
COPY --chown=0:0 journal-part.sh /opt/journal/journal-part
COPY --chown=0:0 journal-part-child.sh /opt/journal/journal-part-child
RUN chmod 0755 /opt/journal /opt/journal/journal-part /opt/journal/journal-part-child \
    && mkdir -m 0755 /opt/journal/control

USER agent
WORKDIR /home/agent
