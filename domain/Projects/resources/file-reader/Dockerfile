# A container that reads the files of one project, mounted read only at /project, for a person who looks at them. Its
# program (rust/files) is mounted too, so a newer one needs no new image.
FROM alpine:3.21

# The agents' own user, so it reads what an agent may read.
USER 10001:10001

ENTRYPOINT ["/opt/journal-files"]
