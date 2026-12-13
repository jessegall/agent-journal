# A short-lived Git that reads a folder's commit and branch, or makes a separate copy of it in a volume of its own.
FROM alpine:3.21

RUN apk add --no-cache git && git config --system --add safe.directory '*'

COPY prepare.sh /opt/checkout/prepare.sh
RUN chmod 0755 /opt/checkout/prepare.sh

# The agents' own user owns a separate copy once it is made.
ENV AGENT_OWNER=10001:10001 SOURCE=/source COPY=/copy

ENTRYPOINT ["/opt/checkout/prepare.sh"]
