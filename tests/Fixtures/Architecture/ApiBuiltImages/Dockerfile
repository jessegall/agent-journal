# syntax=docker/dockerfile:1.20
FROM alpine:3.21
COPY read.sh /opt/file/read.sh
COPY read.sh write.sh /opt/file
COPY lib tools \
    /opt/file/
COPY *.sh /opt/scripts
COPY --chmod=0755 run.sh /opt/run.sh
RUN --mount=type=cache,target=/root/.npm npm ci
