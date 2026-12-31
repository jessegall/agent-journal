# A short-lived container that runs the command of a plugin's tool or dashboard, for a plugin that brings no image of its
# own. It has no network. /data is what a plugin keeps in a project and /cache what its scans remember.
FROM php:8.5-cli

RUN apt-get update \
    && apt-get install --yes --no-install-recommends nodejs python3 \
    && rm -rf /var/lib/apt/lists/*

COPY tool.sh unpack.php /opt/tool/
COPY lib /opt/tool/lib
RUN chmod 0755 /opt/tool/tool.sh && install -d -o 10001 -g 10001 /cache /data

# The agents' own user, whose copy of the checkout it reads; its home is the scratch folder.
ENV HOME=/tmp
USER 10001:10001

ENTRYPOINT ["/opt/tool/tool.sh"]
