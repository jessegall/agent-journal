# A short-lived Git that reads a folder's commit and branch, makes a separate copy of it in a volume of its own, or adds
# a worktree of it there.
FROM alpine:3.21

RUN apk add --no-cache git setpriv && git config --system --add safe.directory '*'

COPY prepare.sh /opt/checkout/prepare.sh
COPY lib/agent-guides.sh /opt/checkout/lib/agent-guides.sh
RUN chmod 0755 /opt/checkout/prepare.sh

# The agents' own user, as whom Git works here, so that user owns a separate copy and a worktree.
ENV AGENT_OWNER=10001:10001 SOURCE=/source COPY=/copy

ENTRYPOINT ["/opt/checkout/prepare.sh"]
