# Claude Code, installed from npm, with its settings already written so it asks nothing on its first start: the
# journal's hooks and MCP server, permissions bypassed inside the container, and the workspaces trusted.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nodejs npm \
    && npm install -g @anthropic-ai/claude-code \
    && rm -rf /var/lib/apt/lists/* /root/.npm
COPY managed-settings.json managed-mcp.json /etc/claude-code/
COPY context-usage.jq /etc/journal/
# Its own folder, where it keeps its native sessions and the account's login is mounted, belongs to the agent.
RUN install -d -o agent -g agent /home/agent/.claude
# The journal's published instructions, when a start brings them, are mounted at /journal/instructions; Claude reads
# them as its personal instructions and skills, and finds none there when a start brings none.
RUN ln -s /journal/instructions/current/AGENTS.md /home/agent/.claude/CLAUDE.md \
    && ln -s /journal/instructions/current/skills /home/agent/.claude/skills
COPY --chown=agent:agent claude.json /home/agent/.claude.json
# The provider marks its working folder trusted through this script before the program starts.
COPY trust-folder.sh /usr/local/bin/journal-trust-folder
RUN chmod 0755 /usr/local/bin/journal-trust-folder
# Claude reports its context window only to its status line, which keeps it for the hook relay.
COPY status-line.sh /usr/local/bin/journal-status-line
RUN chmod 0755 /usr/local/bin/journal-status-line
