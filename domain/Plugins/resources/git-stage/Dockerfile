# A short-lived container that fetches one exact commit of a plugin's Git repository without a login and prints the
# manifest and the files it names, for the journal to stage. It runs nothing the repository holds.
FROM alpine:3.21

RUN apk add --no-cache git jq

COPY fetch.sh /opt/git-stage/fetch.sh
RUN chmod 0755 /opt/git-stage/fetch.sh

# A user of its own, with no home of the journal and no credential.
USER 10001:10001

ENTRYPOINT ["/opt/git-stage/fetch.sh"]
