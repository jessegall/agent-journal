FROM golang:1.26.4-bookworm AS tunler
FROM debian:bookworm-slim AS ngrok
FROM dunglas/frankenphp:1-php8.6 AS php
FROM php AS console
COPY . .
COPY --from=tunler /out/tunler /opt/sharing/bin/tunler
FROM console AS development
FROM console AS app
FROM app AS share
COPY --from=ngrok /out/ngrok /opt/sharing/bin/ngrok
