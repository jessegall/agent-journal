# The journal's front door: Caddy with the journal's settings built in, so a change to them is a new image an install
# puts in place. Named by its exact release, so every journal of one version runs the same server: the time limit for each
# address in the Caddyfile is new in it, and may change in a later one.
FROM caddy:2.11.9-alpine@sha256:003a97808e781aa9f7e75cc2f43d34d461099031faf5e20faefb9f61126836f0
COPY .docker/web/Caddyfile /etc/caddy/Caddyfile
COPY .docker/web/ArtifactViewCaddyfile /etc/caddy/ArtifactViewCaddyfile
# A cluster mounts its own settings over that folder, and reads the routes of shared artifacts here.
COPY .docker/web/ArtifactViewCaddyfile /srv/artifact-view/ArtifactViewCaddyfile
COPY .docker/web/artifact-view.html /srv/artifact-view/artifact-view.html
CMD ["caddy", "run", "--resume", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
