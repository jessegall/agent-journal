# A short-lived container that writes the files a transfer sent into a copy of a project's files, or packs the files a
# machine gets from them.
FROM alpine:3.21

RUN apk add --no-cache git

COPY transfer.sh /opt/file-transfer/transfer.sh
RUN chmod 0755 /opt/file-transfer/transfer.sh

# The agents' own user, so the files belong to the agents as every other file of the copy does.
USER 10001:10001

ENTRYPOINT ["/opt/file-transfer/transfer.sh"]
