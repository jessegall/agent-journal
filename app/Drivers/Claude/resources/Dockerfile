# Claude Code, installed from npm, with its settings already written so it asks nothing on its first start: the
# journal's hooks and MCP server, permissions bypassed inside the container, and the workspace trusted.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nodejs npm \
    && npm install -g @anthropic-ai/claude-code \
    && rm -rf /var/lib/apt/lists/* /root/.npm
COPY managed-settings.json managed-mcp.json /etc/claude-code/
COPY --chown=agent:agent claude.json /home/agent/.claude.json
