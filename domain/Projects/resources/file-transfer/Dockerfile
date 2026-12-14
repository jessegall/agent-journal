# A short-lived container that writes the files a transfer sent into a copy of a project's files mounted at /target.
FROM alpine:3.21

COPY apply.sh /opt/file-transfer/apply.sh
RUN chmod 0755 /opt/file-transfer/apply.sh

# The agents' own user, so the files belong to the agents as every other file of the copy does.
USER 10001:10001

ENTRYPOINT ["/opt/file-transfer/apply.sh"]
