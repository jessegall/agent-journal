// Command journal-exec is the fixed shell executor of a protected-account container: it runs as the tools user and
// serves only the program's user over a private socket.
package main

import (
	"errors"
	"fmt"
	"net"
	"os"
	"os/signal"
	"syscall"

	"journal-runner/executor"
)

func main() {
	_ = os.Remove(executor.SocketPath)
	listener, err := net.ListenUnix("unix", &net.UnixAddr{Name: executor.SocketPath, Net: "unix"})
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-exec: listening failed:", err)
		os.Exit(1)
	}

	if err := os.Chmod(executor.SocketPath, 0o666); err != nil {
		fmt.Fprintln(os.Stderr, "journal-exec: opening the socket failed:", err)
		os.Exit(1)
	}

	fmt.Println(executor.ReadyLine)

	server := executor.NewServer()
	// The init sends SIGTERM when the container's program has ended: the executor drains, then ends.
	draining := make(chan os.Signal, 1)
	signal.Notify(draining, syscall.SIGTERM)
	go func() {
		<-draining
		server.Drain(listener, executor.DrainGrace)
	}()
	if err := server.Serve(listener); err != nil && !errors.Is(err, net.ErrClosed) {
		fmt.Fprintln(os.Stderr, "journal-exec: serving ended:", err)
		os.Exit(1)
	}
}
