# The browser that takes pictures of pages: headless Chromium, the fonts it needs and the program that drives it. It is
# built only once a user asked for it, and runs with no key and no right of its own.
FROM debian:trixie-slim@sha256:faa19aad47c2bab02ff384beff2e98af8a452d6a089015a639b502e123d48979 AS full

RUN apt-get update \
    && apt-get install -y --no-install-recommends chromium-headless-shell php-cli fontconfig fonts-liberation fonts-droid-fallback \
        fonts-noto-color-emoji \
    && rm -rf /var/lib/apt/lists/*

# Puts in /kept only what the browser and PHP read, so that graphics drivers, LLVM and the X11 tools stay out.
COPY resources/image/collect.sh /usr/local/bin/collect
RUN sh /usr/local/bin/collect /kept

# The same slim base with what was kept, without what only installing and administering a system needs.
FROM debian:trixie-slim@sha256:faa19aad47c2bab02ff384beff2e98af8a452d6a089015a639b502e123d48979 AS trimmed

COPY --from=full /kept/ /
RUN rm -rf /usr/lib/*-linux-gnu/perl-base /usr/lib/*-linux-gnu/gconv /usr/lib/*-linux-gnu/libapt-pkg.so* \
        /usr/lib/apt /usr/lib/*-linux-gnu/security /var/lib/dpkg /var/lib/apt /var/cache/apt \
    && ldconfig

# Copied into an empty image, as what is removed in a layer above the base would still take its room.
FROM scratch

COPY --from=trimmed / /
COPY resources/browser /opt/screenshots
RUN chmod -R a+rX /opt/screenshots

USER 10001:10001

ENTRYPOINT ["/usr/bin/php", "-n", "/opt/screenshots/shoot.php"]
