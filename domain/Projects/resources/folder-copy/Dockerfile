# A short-lived container that copies a folder into a volume whole, or compares the two by their files.
FROM alpine:3.21

COPY copy.sh /opt/folder-copy/copy.sh
RUN chmod 0755 /opt/folder-copy/copy.sh

ENV SOURCE=/source TARGET=/target

ENTRYPOINT ["/opt/folder-copy/copy.sh"]
