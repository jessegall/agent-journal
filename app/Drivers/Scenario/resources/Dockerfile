RUN mkdir -p /home/agent/.scenario && chown -R agent:agent /home/agent/.scenario \
    && ln -s /journal/instructions/current/skills /home/agent/.scenario/skills
COPY scenario-hooks.json /etc/journal/scenario-hooks.json
COPY journal-scenario.sh /usr/local/bin/journal-scenario
RUN chmod 0755 /usr/local/bin/journal-scenario
