# A short-lived check that finds a journal link key the agent would see in its project folder.
FROM alpine:3.21

COPY check.sh /opt/link-key-check/check.sh
RUN chmod 0755 /opt/link-key-check/check.sh

ENTRYPOINT ["/opt/link-key-check/check.sh"]
