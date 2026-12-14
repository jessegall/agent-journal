# A short-lived container without network that backs up a folder mounted at /source into /backups, encrypted with age,
# or restores a backup into a volume, to compare it with the folder or to look at it; JOB names the script.
FROM alpine:3.21

RUN apk add --no-cache age diffutils findutils grep tar

COPY backup.sh restore.sh /opt/backup/
RUN chmod 0755 /opt/backup/backup.sh /opt/backup/restore.sh

# The agents' own user owns the files of a restore that is used.
ENV AGENT_OWNER=10001:10001

ENTRYPOINT ["/bin/sh", "-c", "exec /opt/backup/${JOB}.sh"]
