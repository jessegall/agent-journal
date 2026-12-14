# A short-lived container that lists the files of a folder mounted at /folder, read only, for a transfer.
FROM alpine:3.21

RUN apk add --no-cache git

COPY list.sh /opt/file-list/list.sh
RUN chmod 0755 /opt/file-list/list.sh

# The agents' own user, so it reads what an agent may read.
USER 10001:10001

ENTRYPOINT ["/opt/file-list/list.sh"]
