# Codex, installed from npm, with its settings written so it asks nothing on its first start; its hooks sit in the
# system folder, where Codex trusts them as managed, read-only to the agent.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nodejs npm \
    && npm install -g @openai/codex \
    && rm -rf /var/lib/apt/lists/* /root/.npm
RUN install -d -o agent -g agent /home/agent/.codex
COPY --chown=agent:agent config.toml /home/agent/.codex/
COPY --chmod=0444 hooks.json /etc/codex/
COPY context-usage.jq /etc/journal/
