package executor

import (
	"bytes"
	"context"
	"errors"
	"net"
	"os"
	"path/filepath"
	"strings"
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

	// A variable the part's line set reaches the command, over a fixed one of the same name; a malformed one does not.
	output, exit, err = run(Request{Argv: []string{"sh", "-c", `printf %s-%s "$CGO_ENABLED" "$LANG"`}, Cwd: server.Workspace,
		Env: []string{"CGO_ENABLED=0", "LANG=nl_NL.UTF-8", "2BAD=1"}})
	if err != nil || exit.Code != 0 || output != "0-nl_NL.UTF-8" {
		t.Fatalf("the line's variables answered %q %+v %v", output, exit, err)
	}

	// A file redirect is opened here, in the working folder: the output goes to the file, the input comes from it.
	written := filepath.Join(server.Workspace, "main.go")
	output, exit, err = run(Request{Argv: []string{"printf", "package main"}, Cwd: server.Workspace,
		Redirects: []Redirect{{Descriptor: 1, Mode: "write", Path: "main.go"}}})
	read, _ := os.ReadFile(written)
	if err != nil || exit.Code != 0 || output != "" || string(read) != "package main" {
		t.Fatalf("the write redirect answered %q %+v %v and wrote %q", output, exit, err, read)
	}
	output, exit, err = run(Request{Argv: []string{"cat"}, Cwd: server.Workspace,
		Redirects: []Redirect{{Descriptor: 0, Mode: "read", Path: written}}})
	if err != nil || exit.Code != 0 || output != "package main" {
		t.Fatalf("the read redirect answered %q %+v %v", output, exit, err)
	}

	// A redirect that cannot be opened refuses the command with the reason the system gave.
	_, _, err = run(Request{Argv: []string{"printf", "x"}, Cwd: server.Workspace,
		Redirects: []Redirect{{Descriptor: 1, Mode: "write", Path: "missing/main.go"}}})
	if !errors.Is(err, ErrRefused) || !strings.Contains(err.Error(), "no such file or directory") {
		t.Fatalf("a redirect into a missing folder got %v, want a refusal naming why", err)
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

// TestARunWhoseExecutorEndsBeforeItsExitIsLost answers ErrLost when the executor's connection ends with no exit, as a
// killed executor ends it: the part never reached an end of its own.
func TestARunWhoseExecutorEndsBeforeItsExitIsLost(t *testing.T) {
	socket := filepath.Join(t.TempDir(), "exec.sock")
	listener, err := net.ListenUnix("unix", &net.UnixAddr{Name: socket, Net: "unix"})
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	go func() {
		accepted, err := listener.Accept()
		if err == nil {
			_, _ = ReadFrame(accepted)
			_ = accepted.Close()
		}
	}()

	client, err := Dial(context.Background(), socket)
	if err != nil {
		t.Fatal(err)
	}
	_, err = client.Run(context.Background(), Request{Argv: []string{"sleep", "60"}, Cwd: t.TempDir()},
		Streams{Stdout: &bytes.Buffer{}, Stderr: &bytes.Buffer{}})

	if !errors.Is(err, ErrLost) {
		t.Fatalf("a run whose executor ended answered %v, want ErrLost", err)
	}
}
