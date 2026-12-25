# A short-lived container that names the folders in the private snapshot volume mounted at /snapshots and removes those
# it is told to. A new volume takes the owner of /snapshots.
FROM alpine:3.21

COPY folders.sh /opt/kept/folders.sh
RUN chmod 0755 /opt/kept/folders.sh && mkdir /snapshots && chown 10001:10001 /snapshots

# The agents' own user, which owns every snapshot.
USER 10001:10001

ENTRYPOINT ["/opt/kept/folders.sh"]
