# syntax=docker/dockerfile:1.20@sha256:26147acbda4f14c5add9946e2fd2ed543fc402884fd75146bd342a7f6271dc1d

# The image a tunnel gets ngrok added to: the one built here, or a published one without it.
ARG TUNNEL_BASE=tunnel

FROM node:24-bookworm-slim@sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202 AS node

# Tunler for the share service, built from one pinned commit whose source archive must match its checksum; see
# docs/sharing/binaries.md for how the commit and the sum were checked.
FROM golang:1.26.4-bookworm@sha256:b305420a68d0f229d91eb3b3ed9e519fcf2cf5461da4bef997bf927e8c0bfd2b AS tunler
ARG TUNLER_VERSION=v0.2.2
ARG TUNLER_COMMIT=7ddb5d59947f27b06a1801c17af5a62adadd043a
ARG TUNLER_SOURCE_SHA256=644d40a7fd90afdd14bd51f60b3e1862e1edcf5d32d6272fc7d32c44dcb0c0bb
RUN curl -fsSL -o /tmp/tunler.tar.gz "https://codeload.github.com/jessegall/tunler/tar.gz/${TUNLER_COMMIT}" \
    && echo "${TUNLER_SOURCE_SHA256}  /tmp/tunler.tar.gz" | sha256sum -c - \
    && tar -xzf /tmp/tunler.tar.gz -C /tmp \
    && cd "/tmp/tunler-${TUNLER_COMMIT}" \
    && CGO_ENABLED=0 go build -ldflags "-s -w -X main.version=${TUNLER_VERSION}" -o /out/tunler ./cmd/tunler

# ngrok for the share service, one pinned release per architecture, each archive matching its checksum.
FROM debian:bookworm-slim@sha256:8fc23199a66929a35c183c2592c022cd5a99f07fd512fc0e1b9cee4b7329fe2c AS ngrok
ARG TARGETARCH
ARG NGROK_VERSION=3.39.13
# A published image leaves an empty file here: ngrok's terms do not let others give its program out, so each machine
# fetches it from ngrok itself.
ARG NGROK_PROGRAM=fetch
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked --mount=type=cache,target=/var/lib/apt/lists,sharing=locked \
    mkdir -p /out && if [ "${NGROK_PROGRAM}" = leave-out ]; then : > /out/ngrok; exit 0; fi \
    && rm -f /etc/apt/apt.conf.d/docker-clean && apt-get update && apt-get install -y --no-install-recommends ca-certificates curl \
    && case "${TARGETARCH}" in \
        amd64) url="https://bin.equinox.io/a/h2cqbjsNLj7/ngrok-v3-${NGROK_VERSION}-linux-amd64.tar.gz"; sum="233e0647849913e6404150c1e9c5e4f31c1368aefee330958d038d7afecb8f2e" ;; \
        arm64) url="https://bin.equinox.io/a/j83dYTwHiq9/ngrok-v3-${NGROK_VERSION}-linux-arm64.tar.gz"; sum="fb41ee8f251969f6e399ef03122f791ae537155dfd9ac4c0baf108aca95c17d7" ;; \
        *) echo "ngrok is pinned for amd64 and arm64 only, not ${TARGETARCH}" >&2; exit 1 ;; \
    esac \
    && curl -fsSL -o /tmp/ngrok.tar.gz "${url}" \
    && echo "${sum}  /tmp/ngrok.tar.gz" | sha256sum -c - \
    && tar -xzf /tmp/ngrok.tar.gz -C /out ngrok

# The server named by its exact release, so every journal of one version runs the same one.
FROM dunglas/frankenphp:1.14.3-php8.6.1@sha256:277a8773f66749cf56f64d645ac9277797dd9c7c7cc728f4c66eee5bc860143e AS frankenphp

FROM frankenphp AS tunnel
WORKDIR /app
COPY --from=tunler /out/tunler /opt/sharing/bin/tunler
COPY --from=ngrok /out/ngrok /opt/sharing/bin/ngrok
COPY --chmod=0644 domain/JournalLinks/resources/tunnels/ngrok.yml /app/domain/JournalLinks/resources/tunnels/ngrok.yml
COPY --chmod=0644 .docker/app/tunnel-service.php /opt/sharing/tunnel-service.php
RUN install -d -o 65534 -g 65534 -m 0700 /run/journal-tunnel
USER 65534:65534
ENTRYPOINT ["php", "-d", "display_errors=0", "-d", "log_errors=0", "/opt/sharing/tunnel-service.php"]

# A tunnel image that was downloaded, with ngrok fetched from ngrok on this machine. Nothing is compiled.
FROM ${TUNNEL_BASE} AS tunnel-with-ngrok
COPY --from=ngrok /out/ngrok /opt/sharing/bin/ngrok

# PHP itself as the server runs it, built from the source its image holds, with the repairs no release of PHP has yet. A
# repair PHP has taken over no longer applies and stops the build: remove its file then, and this stage with the last one.
FROM frankenphp AS php-library
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked --mount=type=cache,target=/var/lib/apt/lists,sharing=locked \
    rm -f /etc/apt/apt.conf.d/docker-clean && apt-get update && apt-get install -y --no-install-recommends \
        bison libargon2-dev libcurl4-openssl-dev libonig-dev libreadline-dev libsodium-dev libsqlite3-dev libssl-dev \
        libxml2-dev patch zlib1g-dev
COPY .docker/app/php-repairs/ /repairs/
RUN docker-php-source extract && cd /usr/src/php \
    && for repair in /repairs/*.patch; do patch -p1 --fuzz=0 < "$repair" || exit 1; done \
    && export CFLAGS="$PHP_CFLAGS" CPPFLAGS="$PHP_CPPFLAGS" LDFLAGS="$PHP_LDFLAGS" PHP_UNAME='Linux - Docker' \
    && eval "./configure $(php-config --configure-options | sed 's/ PHP_UNAME=.*//')" \
    && make -j"$(nproc)" libphp.la \
    && mkdir /out && cp .libs/libphp.so /out/ && strip --strip-all /out/libphp.so && docker-php-source delete

# PHP with the journal's extensions and Composer, and nothing of the journal: it changes only with the PHP version or
# the extension list, so every later stage starts from its cache.
FROM frankenphp AS php

COPY --from=php-library /out/libphp.so /usr/local/lib/libphp.so

RUN install-php-extensions pcntl pdo_pgsql intl zip bcmath opcache mbstring

# git for the tests that build temporary repositories, jq for the scripts that read or write JSON
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked --mount=type=cache,target=/var/lib/apt/lists,sharing=locked \
    rm -f /etc/apt/apt.conf.d/docker-clean && apt-get update && apt-get install -y --no-install-recommends git jq

# phpredis from one pinned commit with the submodules that commit names: its PECL release does not build against PHP 8.6 yet
ARG PHPREDIS_COMMIT=5b37edb9980cdfa61ac048fa4b858aab4a3a3d24
RUN git init -q /tmp/phpredis && cd /tmp/phpredis \
    && git fetch -q --depth 1 https://github.com/phpredis/phpredis "${PHPREDIS_COMMIT}" && git checkout -q FETCH_HEAD \
    && git submodule update -q --init --recursive --depth 1 \
    && phpize && ./configure && make -j"$(nproc)" && make install \
    && docker-php-ext-enable redis && rm -rf /tmp/phpredis

COPY --from=composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e /usr/bin/composer /usr/bin/composer

# Every journal worker runs PHP's console, which compiles its code into its own memory unless opcache is on for it
COPY .docker/app/php/opcache.ini $PHP_INI_DIR/conf.d/journal-opcache.ini
COPY .docker/app/php/requests.ini $PHP_INI_DIR/conf.d/journal-requests.ini
RUN mkdir -p /tmp/opcache && chmod 1777 /tmp/opcache

WORKDIR /app

# The Composer packages a running journal needs and their autoloader, from composer.json and composer.lock alone: the
# autoloader maps each namespace to its folder, so the code itself is never needed here and a code change never reinstalls
# anything.
FROM php AS vendor

COPY composer.json composer.lock .docker/app/install-packages.sh ./
# A package a copy of the journal keeps in packages/ is copied into vendor, not linked, so every stage holds it.
COPY packages/ ./packages/
RUN --mount=type=secret,id=github_key --mount=type=cache,target=/root/.cache/composer \
    COMPOSER_CACHE_DIR=/root/.cache/composer COMPOSER_MIRROR_PATH_REPOS=1 \
    sh install-packages.sh /run/secrets/github_key --no-interaction --prefer-dist --no-scripts --no-dev

# The same packages with those for tests and tools, which only the development image holds.
FROM vendor AS development-vendor

RUN --mount=type=secret,id=github_key --mount=type=cache,target=/root/.cache/composer \
    COMPOSER_CACHE_DIR=/root/.cache/composer \
    sh install-packages.sh /run/secrets/github_key --no-interaction --prefer-dist --no-scripts

# The npm packages, from package.json and package-lock.json alone.
FROM node AS node-modules

WORKDIR /app

COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci

# PHP with the pinned gateway programs and the folders a running journal writes, and nothing of the journal's code:
# every stage that holds the code builds on it and copies the code last, with no step after it. A named volume mounted
# on an empty folder takes its mode on first use: runs' output and the sealed integration credentials owner-only, and
# the files of the connection service, which its user writes.
FROM php AS runtime

COPY --from=tunler /out/tunler /opt/sharing/bin/tunler
COPY --from=ngrok /out/ngrok /opt/sharing/bin/ngrok
RUN mkdir -p bootstrap/cache storage/app/integrations storage/integration-secrets storage/app/process-output \
        storage/app/private storage/app/public storage/framework/cache/data storage/framework/cache/locks \
        storage/framework/sessions storage/framework/testing storage/framework/views storage/installation storage/logs \
    && chmod 0700 storage/integration-secrets storage/app/process-output \
    && install -d -o 65534 -g 65534 /srv/journal/machine-data

# The packages with the extensions beside them. The credential service keeps the stage without them.
FROM vendor AS extended-vendor

COPY extensions/ /tmp/extensions/
COPY .docker/app/place-extensions.sh /tmp/
RUN sh /tmp/place-extensions.sh /tmp/extensions ./vendor

# The extensions tried against this code, and the routes and types with those that fit; without any, what is committed.
FROM runtime AS extension-types

COPY --from=extended-vendor /app/vendor ./vendor
COPY . .
RUN --network=none sh .docker/app/write-extension-types.sh

# Only inputs read by Vite and Tailwind, with their project paths kept.
FROM scratch AS frontend-sources

COPY --parents package.json package-lock.json vite*.ts tsconfig*.json \
    resources/js resources/css resources/views domain/*/resources/js domain/Core/*/resources/js /frontend/
COPY --from=extension-types /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    /frontend/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
# The screens and colours of the packages the journal is extended with, where composer.json requires any.
COPY --from=extension-types --parents /app/./vendor/*/*/resources /app/./vendor/*/*/replaces \
    /app/./vendor/*/*/domain/*/resources /frontend/

# The fonts of the screens, fetched into the plugin's cache before any code of an extension is in the build.
FROM node-modules AS fonts

COPY vite.fonts.ts vite.fetch-fonts.config.ts ./
RUN npx vp build --config vite.fetch-fonts.config.ts

# The frontend build, in Node alone: the routes and types are written already, so the Wayfinder plugin does not call PHP.
# It has no network, as the screens of an extension are part of it.
FROM fonts AS frontend

COPY --from=frontend-sources /frontend/ ./
COPY --from=extension-types /app/resources/js/routes ./resources/js/routes
COPY --from=extension-types /app/resources/js/actions ./resources/js/actions
COPY --from=extension-types /app/resources/js/wayfinder ./resources/js/wayfinder
COPY --from=extension-types /app/resources/js/generated ./resources/js/generated

# The websocket's public key is built into the frontend; the image never sees the .env it comes from.
ARG VITE_REVERB_APP_KEY=""
RUN --network=none WAYFINDER_GENERATED=1 npm run build:frontend

# The journal's PHP console: the runtime, the packages and the code, copied last. Its data classes are studied once here,
# so no program that starts does it again. Extensions are off meanwhile, so none of their code runs in this image.
FROM runtime AS console

COPY --from=extended-vendor /app/vendor ./vendor
COPY . .
COPY --from=extension-types /app/bootstrap/cache/extension-fit.json ./bootstrap/cache/
RUN --network=none JOURNAL_EXTENSIONS_OFF=all JOURNAL_WITHOUT_DATABASE=yes php artisan data:cache-structures --no-ansi
RUN --network=none JOURNAL_EXTENSIONS_OFF=all JOURNAL_WITHOUT_DATABASE=yes php artisan journal:record-build-values --no-ansi

# The sh of a Mac is bash 3.2, which reads some lines otherwise than the sh of this image: the tests of what runs on the
# machine of a user go through both. It comes with the libraries it needs, as its image is built on another system.
FROM bash:3.2@sha256:cf0cad9724a4ef6abc3a94e83bb3b7622770ed3063f4a4827339c0ab62d2b643 AS mac-shell
RUN mkdir -p /out/lib \
    && cp /usr/local/bin/bash /out/sh \
    && cp -L /lib/ld-musl-*.so.1 /out/lib/ \
    && ldd /usr/local/bin/bash | sed -n 's/.*=> \(\/[^ ]*\).*/\1/p' \
        | while read -r library; do cp -L "$library" /out/lib/; done

FROM rust:1.99.1-bookworm AS rust-formatter
RUN rustup component add rustfmt \
    && binary=$(rustup which rustfmt) \
    && libraries="${binary%/bin/rustfmt}/lib" \
    && mkdir -p /out/bin /out/lib \
    && cp "$binary" /out/bin/ \
    && cp "$libraries"/librustc_driver-*.so "$libraries"/libLLVM*.so* /out/lib/

# Local development on the Mac: the runtime with Node and the npm packages, for the Vite dev server and the frontend
# commands run in the app container. The source is mounted over /app; the code copied last keeps the image whole.
FROM runtime AS development

COPY --from=rust-formatter /out /opt/rustfmt
ENV PATH="/opt/rustfmt/bin:${PATH}"
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
COPY --from=node-modules /app/node_modules ./node_modules
COPY --from=development-vendor /app/vendor ./vendor
# The jq of Debian 12 beside the newer one of this image, for the tests of the scripts that meet it. Its release has no
# file for arm64, where it runs emulated.
ADD --checksum=sha256:af986793a515d500ab2d35f8d2aecd656e764504b789b66d7e1a0b727a124c44 --chmod=0755 \
    https://github.com/jqlang/jq/releases/download/jq-1.6/jq-linux64 /opt/jq-1.6/jq
COPY --from=mac-shell /out/ /opt/bash-3.2/
RUN machine=$(uname -m) \
    && ln -s "/opt/bash-3.2/lib/ld-musl-$machine.so.1" "/lib/ld-musl-$machine.so.1" \
    && printf '/opt/bash-3.2/lib\n' > "/etc/ld-musl-$machine.path" \
    && /opt/bash-3.2/sh -c 'case "$BASH_VERSION" in 3.2.*) ;; *) exit 1 ;; esac'
COPY . .

EXPOSE 54706

CMD ["sh", ".docker/app/serve.sh"]

# The served application includes the built frontend, with no Node.
FROM runtime AS app

COPY --from=extended-vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
COPY . .
COPY --from=extension-types /app/bootstrap/cache/extension-fit.json ./bootstrap/cache/
RUN --network=none sh .docker/app/check-extension-pages.sh
RUN --network=none JOURNAL_EXTENSIONS_OFF=all JOURNAL_WITHOUT_DATABASE=yes php artisan data:cache-structures --no-ansi
RUN --network=none JOURNAL_EXTENSIONS_OFF=all JOURNAL_WITHOUT_DATABASE=yes php artisan journal:record-build-values --no-ansi

EXPOSE 54706

CMD ["sh", ".docker/app/serve.sh"]

# The credential service: the journal's PHP code and packages without the frontend, run as its own user, the only
# container that holds the credentials key and the sealed credentials. It answers the credential operations on a Unix
# socket and publishes no port; a change to the frontend alone never rebuilds it.
FROM runtime AS credentials

RUN useradd --uid 10020 --no-create-home --shell /usr/sbin/nologin journal-credentials \
    && mkdir -p /srv/journal/credentials /run/journal-credentials \
    && chown -R journal-credentials /srv/journal/credentials /run/journal-credentials storage bootstrap \
    && chmod 0700 /srv/journal/credentials

COPY --from=vendor /app/vendor ./vendor
COPY --chown=journal-credentials --exclude=resources/js --exclude=tests --exclude=extensions . .
COPY --from=extension-types /app/bootstrap/cache/extension-fit.json ./bootstrap/cache/

USER journal-credentials

CMD ["frankenphp", "run", "--config", ".docker/credentials/Caddyfile"]
