# A short-lived container without network that copies one session from the transcripts mounted under /accounts into /target.
FROM alpine:3.21

COPY fetch-session.sh /opt/session-fetch/fetch-session.sh
RUN chmod 0755 /opt/session-fetch/fetch-session.sh

# The agents' own user wrote the transcripts, so a link one of them holds leads nowhere that user may not go.
USER 10001:10001

ENTRYPOINT ["/opt/session-fetch/fetch-session.sh"]
