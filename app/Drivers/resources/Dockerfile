# The base of every agent image: what each agent needs. A driver's own Dockerfile steps go in at the driver marker.
# Nothing is fetched while it builds: the base is pinned by digest (base.ref), and the packages and Node.js lie in the
# build folder, each checked against its lock first.
FROM {{ base }}
COPY debs/ /tmp/debs/
RUN apt-get install -y --no-install-recommends /tmp/debs/*.deb && rm -rf /tmp/debs
# In a cluster an image reaches the outside over HTTPS alone, so what a toolkit installs with apt comes over HTTPS too.
RUN sed -i 's|^URIs: http://|URIs: https://|' /etc/apt/sources.list.d/debian.sources
COPY node.tar.xz /tmp/node.tar.xz
RUN tar -xJf /tmp/node.tar.xz -C /usr/local --strip-components=1 --no-same-owner && rm /tmp/node.tar.xz
RUN useradd --create-home --uid 10001 agent
# Every tool that uses Docker (make, compose, a test library, a script of the project) reaches the project's own Docker
# through this one socket. journal-docker-door stands there and has that Docker started by the first connection. The
# agent never sees the host's Docker or the socket that runs the agents.
RUN install -d /run/project-docker && install -d -o agent -g agent /run/journal-docker \
    && ln -s /run/journal-docker/docker.sock /var/run/docker.sock
ENV DOCKER_HOST=unix:///var/run/docker.sock
COPY journal-docker-door.sh /usr/local/bin/journal-docker-door
RUN chmod 0755 /usr/local/bin/journal-docker-door
# A session in no project works in its own scratch folder, a volume the agent's user owns.
RUN mkdir -p /projects/scratch && chown agent:agent /projects/scratch
# The journal's address the hook relay trusts and that of the signals Redis beside it (.docker/signals/start.sh), read
# from files the agent cannot redirect through its environment.
RUN mkdir -p /etc/journal && printf 'http://journal:54700\n' > /etc/journal/origin \
    && printf 'journal:6379\n' > /etc/journal/signals
# A kept driver's provider is served on a socket in its own stdio folder, which the journal's driver owner connects to.
RUN install -d -o agent -g agent /run/journal-driver
COPY journal-provider.sh /usr/local/bin/journal-provider
RUN chmod 0755 /usr/local/bin/journal-provider

COPY journal-provider-keep.sh /usr/local/bin/journal-provider-keep
COPY journal-provider-attach.sh /usr/local/bin/journal-provider-attach
RUN chmod 0755 /usr/local/bin/journal-provider-keep /usr/local/bin/journal-provider-attach
# Every driver's hooks run this script, which relays them to the journal.
COPY journal-hook.sh /usr/local/bin/journal-hook
COPY texts.sh signed-request.sh hook-transcript.sh hook-branch.sh hook-answer.sh journal-programs.sh \
    /usr/local/share/journal/lib/
COPY texts.tsv /usr/local/share/journal/texts.tsv
COPY journal-hook-check.sh /usr/local/bin/journal-hook-check
RUN chmod 0755 /usr/local/bin/journal-hook /usr/local/bin/journal-hook-check
# After each finished tool the hook starts this scan, which reports the files the working folder changed.
COPY journal-file-report.sh /usr/local/bin/journal-file-report
RUN chmod 0755 /usr/local/bin/journal-file-report

# Git reaches GitHub through the journal, also at an address of SSH. The journal adds the login of the connected account
# itself; the container never holds it.
COPY journal-git-credential.sh /usr/local/bin/journal-git-credential
RUN chmod 0755 /usr/local/bin/journal-git-credential \
    && git config --system url.http://journal:54700/git/github/.insteadOf https://github.com/ \
    && git config --system --add url.http://journal:54700/git/github/.insteadOf git@github.com: \
    && git config --system --add url.http://journal:54700/git/github/.insteadOf ssh://git@github.com/ \
    && git config --system credential.http://journal:54700.helper /usr/local/bin/journal-git-credential

# The GitHub command line works through the journal too, with the account chosen in the chat.
COPY gh.tar.gz /tmp/gh.tar.gz
COPY journal-gh.sh /usr/local/bin/gh
COPY journal-gh-git.sh /usr/local/lib/gh/git/git
RUN tar -xzf /tmp/gh.tar.gz -C /usr/local/lib/gh --strip-components=2 --no-same-owner --wildcards '*/bin/gh' \
    && rm /tmp/gh.tar.gz \
    && chmod 0755 /usr/local/bin/gh /usr/local/lib/gh/gh /usr/local/lib/gh/git/git

COPY journal-command-executor.sh /usr/local/bin/journal-command-executor
COPY journal-line-reporter.sh /usr/local/bin/journal-line-reporter
RUN chmod 0755 /usr/local/bin/journal-command-executor /usr/local/bin/journal-line-reporter
# Runs a process an agent started with the journal's tool, beside its turns.
COPY journal-process.sh /usr/local/bin/journal-process
RUN chmod 0755 /usr/local/bin/journal-process
# Together they end what a command left running, in this container and in those it reached, and read the processor time
# and the memory it uses there.
COPY end-programs.sh end-orphans.sh container-programs.sh copies-folder.sh sweep-containers.sh command-times.sh \
    command-memory.sh mark-line.sh /usr/local/share/journal/lib/
COPY staying.txt /usr/local/share/journal/lib/staying/driver.txt
COPY end-commands.sh /usr/local/share/journal/end-commands.sh
# Stands before the real docker for the commands of the agent and marks what they start in a container.
COPY docker /usr/local/share/journal/programs/docker
RUN chmod 0755 /usr/local/share/journal/programs/docker
COPY journal-process-stop.sh /usr/local/bin/journal-process-stop
RUN chmod 0755 /usr/local/bin/journal-process-stop
# Ends every few minutes what no command that runs can have started.
COPY journal-container-sweep.sh /usr/local/bin/journal-container-sweep
RUN chmod 0755 /usr/local/bin/journal-container-sweep
# Proves that a program of the image is found under its name and runs.
COPY journal-check-program.sh /usr/local/bin/journal-check-program
RUN chmod 0755 /usr/local/bin/journal-check-program

# driver

USER agent
WORKDIR /home/agent
# An image whose shell or jq cannot run the hook relay is not built.
RUN journal-hook-check
