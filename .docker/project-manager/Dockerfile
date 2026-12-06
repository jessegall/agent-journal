# The project manager: a short-lived container that prepares one exported project folder and answers a receipt.
FROM php:8.4.1-cli-alpine3.21

RUN apk add --no-cache git

COPY clone.php folder.php observe.php prepare.php worktree.php /opt/project-manager/
RUN chmod 0644 /opt/project-manager/*.php

# The mount point belongs to the agents' user, which an empty named volume takes over when it is first mounted here.
RUN mkdir /export && chown 10001:10001 /export

# The agents' own user, so a folder the manager prepares is the agents' to use.
USER 10001:10001

ENTRYPOINT ["php"]
