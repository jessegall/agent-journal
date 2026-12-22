# A short-lived container that copies the allowed files of a checkout mounted read only at /folder into the private
# snapshot folder mounted at /snapshot, for a check.
FROM alpine:3.21

RUN apk add --no-cache git

COPY capture.sh /opt/snapshot/capture.sh
RUN chmod 0755 /opt/snapshot/capture.sh

# The agents' own user, so it reads only what an agent may read.
USER 10001:10001

ENTRYPOINT ["/opt/snapshot/capture.sh"]
