# The base of every agent image: what each agent needs. A driver's own Dockerfile steps go in at the driver marker.
FROM debian:bookworm-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends bash ca-certificates curl git \
    && rm -rf /var/lib/apt/lists/*
RUN useradd --create-home --uid 10001 agent

# driver

USER agent
WORKDIR /home/agent
