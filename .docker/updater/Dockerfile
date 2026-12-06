# The updater: the Docker client with compose, git and PHP, and nothing else. It fetches update.sh from the
# repository every minute and runs it.
FROM docker:29-cli
RUN apk add --no-cache git php84 php84-curl curl && ln -sf /usr/bin/php84 /usr/bin/php
COPY .docker/updater/loop.sh /usr/local/bin/journal-updater
ENTRYPOINT ["sh", "/usr/local/bin/journal-updater"]
