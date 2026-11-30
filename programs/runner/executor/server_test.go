package executor

import (
	"bytes"
	"context"
	"errors"
	"net"
	"path/filepath"
	"testing"
	"time"
)

// The commands a test sends each run, enough for a lost last output to show in a run that loses it at all.
const outputRuns = 200

// TestEveryRunDeliversItsOutputBeforeItsExit runs a command that prints and exits at once, again and again: its
// output must arrive before its exit every time, as a command's output was lost when the pipes closed at its exit.
func TestEveryRunDeliversItsOutputBeforeItsExit(t *testing.T) {
	socket := filepath.Join(t.TempDir(), "exec.sock")
	listener, err := net.ListenUnix("unix", &net.UnixAddr{Name: socket, Net: "unix"})
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	server := Server{AllowedUID: 10001, Workspace: t.TempDir(), Home: t.TempDir(), parts: &parts{},
		peerUID: func(*net.UnixConn) (int, error) { return 10001, nil }}
	go func() { _ = server.Serve(listener) }()

	for run := range outputRuns {
		client, err := Dial(context.Background(), socket)
		if err != nil {
			t.Fatal(err)
		}
		var output bytes.Buffer
		exit, err := client.Run(context.Background(), Request{Argv: []string{"printf", "10002"}, Cwd: server.Workspace},
			Streams{Stdout: &output, Stderr: &bytes.Buffer{}})
		if err != nil || exit.Code != 0 {
			t.Fatalf("run %d ended %+v, %v", run, exit, err)
		}
		if output.String() != "10002" {
			t.Fatalf("run %d delivered %q before its exit, not its output", run, output.String())
		}
	}
}

func TestAFixedArgvRunsWithoutAShellAndARequestWithoutOneIsRefused(t *testing.T) {
	socket := filepath.Join(t.TempDir(), "exec.sock")
	listener, err := net.ListenUnix("unix", &net.UnixAddr{Name: socket, Net: "unix"})
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	server := Server{AllowedUID: 10001, Workspace: t.TempDir(), Home: t.TempDir(), parts: &parts{},
		peerUID: func(*net.UnixConn) (int, error) { return 10001, nil }}
	go func() { _ = server.Serve(listener) }()

	run := func(request Request) (string, Exit, error) {
		client, err := Dial(context.Background(), socket)
		if err != nil {
			t.Fatal(err)
		}
		var output bytes.Buffer
		exit, err := client.Run(context.Background(), request, Streams{Stdout: &output, Stderr: &bytes.Buffer{}})
		return output.String(), exit, err
	}

	output, exit, err := run(Request{Argv: []string{"printf", "%s", "$HOME; not expanded"}, Cwd: server.Workspace})
	if err != nil || exit.Code != 0 || output != "$HOME; not expanded" {
		t.Fatalf("the fixed argv answered %q %+v %v", output, exit, err)
	}
	if _, _, err := run(Request{Cwd: server.Workspace}); !errors.Is(err, ErrRefused) {
		t.Fatalf("a request with no argv got %v, want ErrRefused", err)
	}
}

func TestADrainingExecutorFinishesTheRunningPartBeforeItCloses(t *testing.T) {
	socket := filepath.Join(t.TempDir(), "exec.sock")
	listener, err := net.ListenUnix("unix", &net.UnixAddr{Name: socket, Net: "unix"})
	if err != nil {
		t.Fatal(err)
	}
	server := Server{AllowedUID: 10001, Workspace: t.TempDir(), Home: t.TempDir(), parts: &parts{},
		peerUID: func(*net.UnixConn) (int, error) { return 10001, nil }}
	served := make(chan error, 1)
	go func() { served <- server.Serve(listener) }()

	client, err := Dial(context.Background(), socket)
	if err != nil {
		t.Fatal(err)
	}
	ran := make(chan Exit, 1)
	go func() {
		exit, _ := client.Run(context.Background(), Request{Argv: []string{"sleep", "0.3"}, Cwd: server.Workspace},
			Streams{Stdout: &bytes.Buffer{}, Stderr: &bytes.Buffer{}})
		ran <- exit
	}()
	time.Sleep(100 * time.Millisecond)
	go server.Drain(listener, 50*time.Millisecond)

	if exit := <-ran; exit.Code != 0 {
		t.Fatalf("the running part ended %+v while the executor drained", exit)
	}
	if err := <-served; !errors.Is(err, net.ErrClosed) {
		t.Fatalf("the executor did not close after draining: %v", err)
	}
}
