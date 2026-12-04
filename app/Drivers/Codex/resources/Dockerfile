# Codex, installed from npm, with its settings and hooks already written so it asks nothing on its first start.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nodejs npm \
    && npm install -g @openai/codex \
    && rm -rf /var/lib/apt/lists/* /root/.npm
RUN install -d -o agent -g agent /home/agent/.codex
COPY --chown=agent:agent config.toml hooks.json /home/agent/.codex/
COPY context-usage.jq /etc/journal/
