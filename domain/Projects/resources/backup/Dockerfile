# A short-lived container without network that backs up a folder mounted at /source into /backups, encrypted with age.
FROM alpine:3.21

RUN apk add --no-cache age grep tar

COPY backup.sh /opt/backup/backup.sh
RUN chmod 0755 /opt/backup/backup.sh

ENTRYPOINT ["/opt/backup/backup.sh"]
