package host

import (
	"context"
	"encoding/binary"
	"fmt"
	"io"

	"github.com/moby/moby/api/pkg/stdcopy"
	"github.com/moby/moby/client"
)

// FollowOutput is the log of a container without a terminal: everything its process printed on its standard output
// and error, from the container's first start on and following it until it ends, so nothing printed before the host
// read it is lost. Read it with NextPrinted, which keeps each piece's stream.
func (containers Containers) FollowOutput(ctx context.Context, name string) (io.ReadCloser, error) {
	return containers.Daemon.ContainerLogs(ctx, name, client.ContainerLogsOptions{
		ShowStdout: true, ShowStderr: true, Follow: true,
	})
}

// mostFrameBytes is the most one frame of a log may claim, so a broken header cannot make the host hold gigabytes.
const mostFrameBytes = 16 << 20

// PrintedExcerpt is one piece of a container's log: what was printed and whether on the error stream.
type PrintedExcerpt struct {
	Bytes   []byte
	IsError bool
}

// NextPrinted reads the next piece of a container's log, as Docker frames it: an eight-byte header naming the stream
// and the size, then the bytes.
func NextPrinted(log io.Reader) (PrintedExcerpt, error) {
	header := make([]byte, 8)
	if _, err := io.ReadFull(log, header); err != nil {
		return PrintedExcerpt{}, err
	}
	size := binary.BigEndian.Uint32(header[4:])
	if size > mostFrameBytes {
		return PrintedExcerpt{}, fmt.Errorf("a log frame of %d bytes is larger than the %d a frame may hold", size, mostFrameBytes)
	}
	printed := make([]byte, size)
	if _, err := io.ReadFull(log, printed); err != nil {
		return PrintedExcerpt{}, err
	}
	return PrintedExcerpt{Bytes: printed, IsError: header[0] == byte(stdcopy.Stderr)}, nil
}
