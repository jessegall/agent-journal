# The image of an agent in which a recording plays in place of its driver: all else in it is as real agents have it.
ARG REAL
FROM ${REAL}
USER root
COPY --chmod=0755 played-driver.mjs /opt/played/driver.mjs
COPY agents/ /played/
# What Codex calls apply_patch is its own program under another name.
RUN codex=$(find /opt/provider -type f -name codex | head -n 1) \
    && { [ -z "$codex" ] || ln -s "$codex" /usr/local/bin/apply_patch; } \
    && for driver in claude codex; do rm -f "/usr/local/bin/$driver" && cp /opt/played/driver.mjs "/usr/local/bin/$driver"; done
# A hook of a played agent finds these first, so the play counts each program it starts. A shell is what runs them.
COPY --chmod=0755 write-counting-programs.sh /opt/played/
RUN sh /opt/played/write-counting-programs.sh /opt/played/counting
USER agent
