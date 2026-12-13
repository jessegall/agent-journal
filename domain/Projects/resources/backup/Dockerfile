# A short-lived container without network that backs up a folder mounted at /source into /backups, encrypted with age,
# or restores a backup into a test volume and compares it with the folder; JOB names the script.
FROM alpine:3.21

RUN apk add --no-cache age diffutils findutils grep tar

COPY backup.sh restore-test.sh /opt/backup/
RUN chmod 0755 /opt/backup/backup.sh /opt/backup/restore-test.sh

ENTRYPOINT ["/bin/sh", "-c", "exec /opt/backup/${JOB}.sh"]
