# The journal's front door: Caddy with the journal's settings built in, so a change to them is a new image an install
# puts in place. Named by its exact release, so every journal of one version runs the same server; from 2.11.2 on it counts
# the failures of an app it found by name, which fail_duration in the Caddyfile needs.
FROM caddy:2.11.9-alpine@sha256:003a97808e781aa9f7e75cc2f43d34d461099031faf5e20faefb9f61126836f0
COPY .docker/web/Caddyfile /etc/caddy/Caddyfile
