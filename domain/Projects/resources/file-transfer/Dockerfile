# A short-lived container that writes the files a transfer sent into a copy of a project's files, or packs the files a
# machine gets from them.
FROM alpine:3.21

RUN apk add --no-cache git

COPY transfer.sh private-paths.sh /opt/file-transfer/
COPY lib/branch-bundle.sh lib/private-bundle.sh lib/commit-export.sh /opt/file-transfer/lib/
RUN chmod 0755 /opt/file-transfer/transfer.sh

# The agents' own user, so the files belong to the agents as every other file of the copy does. A new volume takes the
# owner of the folder it is mounted on, so that user can write the first files into it.
RUN mkdir /target && chown 10001:10001 /target
USER 10001:10001

ENTRYPOINT ["/opt/file-transfer/transfer.sh"]
