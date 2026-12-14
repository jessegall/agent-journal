# Codex, installed from npm, with its settings written so it asks nothing on its first start; its hooks sit in the
# system folder, where Codex trusts them as managed, read-only to the agent.
# GPT-6.3 Astra needs Codex 0.177.0 or newer.
RUN apt-get update \
    && apt-get install -y --no-install-recommends nodejs npm \
    && npm install -g "@openai/codex@>=0.177.0" \
    && rm -rf /var/lib/apt/lists/* /root/.npm
RUN install -d -o agent -g agent /home/agent/.codex
# The journal's published instructions, when a start brings them, are mounted at /journal/instructions; Codex reads
# them as its global instructions and its personal skills, and finds none there when a start brings none.
RUN ln -s /journal/instructions/current/AGENTS.md /home/agent/.codex/AGENTS.md \
    && install -d -o agent -g agent /home/agent/.agents \
    && ln -s /journal/instructions/current/skills /home/agent/.agents/skills
COPY --chown=agent:agent config.toml /home/agent/.codex/
# The provider marks its working folder trusted through this script before the program starts.
COPY trust-folder.sh /usr/local/bin/journal-trust-folder
RUN chmod 0755 /usr/local/bin/journal-trust-folder
# Codex runs each command with the agent's login shell as <shell> -c <command>, and takes only a shell it knows by its
# file name, so the journal's shell, which runs the line the journal rewrote, is installed under the name sh.
COPY journal-shell.sh /opt/journal/bin/sh
RUN chmod 0755 /opt/journal/bin/sh && usermod -s /opt/journal/bin/sh agent
COPY hooks.json /etc/codex/hooks.json
RUN chmod 0444 /etc/codex/hooks.json
COPY context-usage.jq /etc/journal/
