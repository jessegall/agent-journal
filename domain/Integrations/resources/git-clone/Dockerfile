# The clone container: a short-lived Git that clones one repository into the folder mounted at /clone.
FROM alpine:3.21

RUN apk add --no-cache git

COPY clone.sh /opt/git-clone/clone.sh
RUN chmod 0755 /opt/git-clone/clone.sh

# The agents' own user owns the cloned folder once the clone ends.
ENV AGENT_OWNER=10001:10001
# Where the repository comes from and the mounted folder it is cloned into.
ENV GIT_HOST=https://github.com CLONE_FOLDER=/clone

ENTRYPOINT ["/opt/git-clone/clone.sh"]
