# A short-lived container that unpacks the files a computer sent for a check, seen read only at /received, into a folder
# of its own in the private snapshot volume mounted at /snapshots. A new volume takes the owner of /snapshots.
FROM alpine:3.21

# The tar of Alpine itself does not say which entries are hard links.
RUN apk add --no-cache tar

COPY unpack.sh /opt/received/unpack.sh
RUN chmod 0755 /opt/received/unpack.sh && mkdir /snapshots && chown 10001:10001 /snapshots

# The agents' own user, as for every other snapshot.
USER 10001:10001

ENTRYPOINT ["/opt/received/unpack.sh"]
