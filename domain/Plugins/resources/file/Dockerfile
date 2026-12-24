# A short-lived container that prints one file of a kept snapshot, from the private snapshot volume mounted read only at
# /snapshots, so a page can show the code of a finding.
FROM alpine:3.21

COPY read.sh /opt/file/read.sh
RUN chmod 0755 /opt/file/read.sh

# The user that owns the snapshots.
USER 10001:10001

ENTRYPOINT ["/opt/file/read.sh"]
