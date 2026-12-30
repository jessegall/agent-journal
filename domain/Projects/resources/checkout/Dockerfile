# A short-lived Git that reads a folder's commit and branch, makes a separate copy of it in a volume of its own, or adds
# a worktree of it there.
FROM alpine:3.21

# The cp of coreutils lets the copies of a project share the blocks of their files, which that of Alpine cannot.
RUN apk add --no-cache coreutils git setpriv && git config --system --add safe.directory '*'

COPY prepare.sh fetch.sh /opt/checkout/
COPY lib /opt/checkout/lib
RUN chmod 0755 /opt/checkout/prepare.sh /opt/checkout/fetch.sh && chmod -R a+rX /opt/checkout

# The agents' own user, as whom Git works here, so that user owns a separate copy and a worktree.
ENV AGENT_OWNER=10001:10001 SOURCE=/source COPY=/copy

ENTRYPOINT ["/opt/checkout/prepare.sh"]
