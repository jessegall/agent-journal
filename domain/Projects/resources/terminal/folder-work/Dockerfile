# The tools commands of agents find beside a project's folder. The user's own machine builds it, and so does the journal,
# through Docker's own API: so without BuildKit, and over https, the only way out of a cluster.
FROM buildpack-deps:stable-curl
RUN sed -i 's|^URIs: http://|URIs: https://|' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git jq make nodejs npm php-cli php-mbstring php-xml \
        python3 ripgrep \
    && rm -rf /var/lib/apt/lists/*
