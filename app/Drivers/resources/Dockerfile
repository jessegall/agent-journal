# The base of every agent image: what each agent needs. A driver's own Dockerfile steps go in at the driver marker.
# Nothing is fetched while it builds: the base is pinned by digest (base.ref), and the packages and Node.js lie in the
# build folder, each checked against its lock first.
FROM {{ base }}
COPY debs/ /tmp/debs/
RUN apt-get install -y --no-install-recommends /tmp/debs/*.deb && rm -rf /tmp/debs
COPY node.tar.xz /tmp/node.tar.xz
RUN tar -xJf /tmp/node.tar.xz -C /usr/local --strip-components=1 --no-same-owner && rm /tmp/node.tar.xz
# Every tool that uses Docker (make, compose, a test library, a script of the project) reaches the project's own Docker
# through this one socket. The journal's relay puts it there on the first connection; until then nothing is behind it,
# and the agent never sees the host's Docker or the socket that runs the agents.
RUN install -d /run/project-docker && ln -s /run/project-docker/docker.sock /var/run/docker.sock
ENV DOCKER_HOST=unix:///var/run/docker.sock
RUN useradd --create-home --uid 10001 agent
# A session in no project works in its own scratch folder, a volume the agent's user owns.
RUN mkdir -p /projects/scratch && chown agent:agent /projects/scratch
# The journal's address the hook relay trusts, read from a file the agent cannot redirect through its environment.
RUN mkdir -p /etc/journal && printf 'http://journal:54700\n' > /etc/journal/origin
# A kept driver's provider is served on a socket in its own stdio folder, which the journal's driver owner connects to.
RUN install -d -o agent -g agent /run/journal-driver
COPY journal-provider.sh /usr/local/bin/journal-provider
RUN chmod 0755 /usr/local/bin/journal-provider
# Every driver's hooks run this script, which relays them to the journal.
COPY journal-hook.sh /usr/local/bin/journal-hook
RUN chmod 0755 /usr/local/bin/journal-hook
# After each finished tool the hook starts this scan, which reports the files the working folder changed.
COPY journal-file-scan.sh /usr/local/bin/journal-file-scan
RUN chmod 0755 /usr/local/bin/journal-file-scan

# Git asks the journal for the login of the connected GitHub account, for GitHub only; with none, Git works without one.
COPY journal-git-credential.sh /usr/local/bin/journal-git-credential
RUN chmod 0755 /usr/local/bin/journal-git-credential \
    && git config --system credential.https://github.com.helper /usr/local/bin/journal-git-credential

COPY journal-segment.sh /usr/local/bin/journal-segment
RUN chmod 0755 /usr/local/bin/journal-segment
# Runs a process an agent started with the journal's tool, beside its turns.
COPY journal-process.sh /usr/local/bin/journal-process
RUN chmod 0755 /usr/local/bin/journal-process
COPY journal-process-stop.sh /usr/local/bin/journal-process-stop
RUN chmod 0755 /usr/local/bin/journal-process-stop
# Proves that a program of the image is found under its name and runs.
COPY journal-check-program.sh /usr/local/bin/journal-check-program
RUN chmod 0755 /usr/local/bin/journal-check-program
# Moves the files of an earlier container's scratch folder into the scratch volume.
COPY journal-scratch-unpack.sh /usr/local/bin/journal-scratch-unpack
RUN chmod 0755 /usr/local/bin/journal-scratch-unpack

# driver

USER agent
WORKDIR /home/agent
