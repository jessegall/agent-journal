# A short-lived container without network that removes one session from the transcripts mounted under /accounts.
FROM alpine:3.21

# The agents' own user wrote the transcripts, so a link one of them holds leads nowhere that user may not go.
USER 10001:10001

# The transcript of a session has its id in its name, and so has the folder Claude keeps beside it.
ENTRYPOINT ["sh", "-c", "find /accounts -name \"*$SESSION_ID*\" -prune -exec rm -rf -- {} +"]
