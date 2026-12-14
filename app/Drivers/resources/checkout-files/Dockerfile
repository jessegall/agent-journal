# A short-lived container that reads files of an agent's folder mounted at /checkout, or replaces one, and prints the outcome.
FROM alpine:3.21

RUN apk add --no-cache git

COPY checkout-files.sh /opt/checkout-files/checkout-files.sh
RUN chmod 0755 /opt/checkout-files/checkout-files.sh

# The agents' own user, so what it may read is what an agent may read.
USER 10001:10001

ENTRYPOINT ["/opt/checkout-files/checkout-files.sh"]
