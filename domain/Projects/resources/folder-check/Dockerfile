# A short-lived container that checks a folder mounted at /folder, read only, and prints what it found.
FROM alpine:3.21

COPY check.sh /opt/folder-check/check.sh
RUN chmod 0755 /opt/folder-check/check.sh

# The agents' own user, so what it may write is what an agent may write.
USER 10001:10001

ENTRYPOINT ["/opt/folder-check/check.sh"]
