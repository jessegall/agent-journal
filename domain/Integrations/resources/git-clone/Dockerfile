# The Git container: a short-lived Git that clones a repository into the volume mounted at /clone, or pushes the
# repository there to its new remote.
FROM alpine:3.21

RUN apk add --no-cache git curl su-exec

COPY run.sh clone.sh push.sh credential.sh /opt/git-clone/
RUN chmod 0755 /opt/git-clone/run.sh /opt/git-clone/clone.sh /opt/git-clone/push.sh /opt/git-clone/credential.sh

# The agents' own user owns the cloned folder once the clone ends.
ENV AGENT_OWNER=10001:10001
# What runs Git in a project's folder as that user, so nothing of the project can read the login.
ENV AGENT_RUNNER="su-exec 10001:10001"
# Where the repository comes from, the mounted volume it is cloned into, and the script Git asks for the login.
ENV GIT_HOST=https://github.com CLONE_FOLDER=/clone REPOSITORY_FOLDER=/clone CREDENTIAL_HELPER=/opt/git-clone/credential.sh

ENTRYPOINT ["/opt/git-clone/run.sh"]
