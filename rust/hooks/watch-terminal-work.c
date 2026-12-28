#include <errno.h>
#include <stdio.h>
#include <sys/inotify.h>
#include <unistd.h>

int main(int argc, char **argv)
{
    if (argc != 2) {
        return 2;
    }

    int descriptor = inotify_init1(IN_CLOEXEC);
    if (descriptor < 0 || inotify_add_watch(descriptor, argv[1], IN_MOVED_TO | IN_DELETE) < 0) {
        return 1;
    }

    /* A blank line marks readiness. A star means the kernel dropped events. */
    if (puts("") < 0 || fflush(stdout) == EOF) {
        return 1;
    }

    union {
        struct inotify_event alignment;
        char bytes[4096];
    } buffer;

    for (;;) {
        ssize_t size = read(descriptor, buffer.bytes, sizeof(buffer.bytes));
        if (size < 0 && errno == EINTR) {
            continue;
        }
        if (size <= 0) {
            return 1;
        }

        for (size_t offset = 0; offset < (size_t)size;) {
            const struct inotify_event *event = (const struct inotify_event *)&buffer.bytes[offset];
            offset += sizeof(*event) + event->len;

            if (event->mask & IN_IGNORED) {
                return 1;
            }
            if (event->mask & IN_Q_OVERFLOW) {
                if (puts("*") < 0) {
                    return 1;
                }
            } else if (event->len > 0 && puts(event->name) < 0) {
                return 1;
            }
        }

        if (fflush(stdout) == EOF) {
            return 1;
        }
    }
}
