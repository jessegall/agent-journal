# A short-lived container without network that copies the session transcripts mounted at /source into /target.
FROM alpine:3.21

# The agents' own user wrote both folders, so a link one of them holds leads nowhere that user may not go.
USER 10001:10001

ENTRYPOINT ["cp", "-R", "-P", "/source/.", "/target/"]
