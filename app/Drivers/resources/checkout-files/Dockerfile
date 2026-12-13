# A short-lived container that reads files of an agent's folder mounted at /checkout, read only, and prints them.
FROM alpine:3.21

COPY read-files.sh /opt/checkout-files/read-files.sh
RUN chmod 0755 /opt/checkout-files/read-files.sh

# The agents' own user, so what it may read is what an agent may read.
USER 10001:10001

ENTRYPOINT ["/opt/checkout-files/read-files.sh"]
