package runworker

import (
	"errors"
	"os/exec"
	"sync"
)

// custody is one owned run: its output so far, its exit once it ended, and a channel closed at its end.
type custody struct {
	output   *boundedOutput
	done     chan struct{}
	exitCode int
}

func (held *custody) wait(command *exec.Cmd) {
	err := command.Wait()
	var exited *exec.ExitError
	switch {
	case err == nil:
		held.exitCode = 0
	case errors.As(err, &exited):
		held.exitCode = exited.ExitCode()
	default:
		held.exitCode = -1
	}
	close(held.done)
}

func (held *custody) state() string {
	select {
	case <-held.done:
		return "ended"
	default:
		return "owned"
	}
}

// boundedOutput keeps the first bytes a run printed, up to its limit, and counts the rest as left out.
type boundedOutput struct {
	mutex   sync.Mutex
	limit   int
	kept    []byte
	leftOut int
}

func (output *boundedOutput) Write(bytes []byte) (int, error) {
	output.mutex.Lock()
	defer output.mutex.Unlock()
	room := output.limit - len(output.kept)
	if room >= len(bytes) {
		output.kept = append(output.kept, bytes...)
		return len(bytes), nil
	}
	if room > 0 {
		output.kept = append(output.kept, bytes[:room]...)
	}
	output.leftOut += len(bytes) - max(room, 0)
	return len(bytes), nil
}

func (output *boundedOutput) String() string {
	output.mutex.Lock()
	defer output.mutex.Unlock()
	return string(output.kept)
}
