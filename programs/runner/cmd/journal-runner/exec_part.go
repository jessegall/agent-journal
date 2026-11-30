package main

import (
	"context"
	"errors"
	"flag"
	"fmt"
	"os"
	"os/signal"
	"strconv"
	"strings"
	"syscall"

	"journal-runner/executor"
)

// lostExecutorCode is the exit code of a part whose executor ended before it answered how the part ended: the
// supervisor records that part as lost, never as an end of its own; 125 is the code a container runtime gives its own
// failure.
const lostExecutorCode = 125

// relayedSignals are the signals the supervisor sends a part, passed on to the part the executor runs.
var relayedSignals = map[os.Signal]string{syscall.SIGINT: "INT", syscall.SIGTERM: "TERM", syscall.SIGHUP: "HUP"}

// execPart runs one admitted part of a contained run through the container's executor, as the supervisor's own child:
// its input, output and the signals it is sent pass through, and it ends with the part's exit code, or 128 and the
// signal that ended it. The supervisor waits on this process, never on the executor's child.
//
//	journal-runner exec-part --socket <executor socket> --cwd <folder in the workspace> [--env NAME=VALUE ...] -- <argv...>
func execPart(arguments []string) error {
	flags := flag.NewFlagSet("exec-part", flag.ContinueOnError)
	socket := flags.String("socket", "", "the container executor's socket")
	cwd := flags.String("cwd", "", "the folder of the workspace the part runs in")
	var set variables
	flags.Var(&set, "env", "a variable the part's own line set, NAME=VALUE; repeat it for each")
	var redirected redirects
	flags.Var(&redirected, "redirect", "a file redirect, DESCRIPTOR:read|write|append:PATH; repeat it for each")
	if err := flags.Parse(arguments); err != nil {
		return err
	}
	if *socket == "" || flags.NArg() == 0 {
		return errors.New("exec-part needs --socket and the part's argv after --")
	}

	client, err := executor.Dial(context.Background(), *socket)
	if err != nil {
		return err
	}
	exit, err := client.Run(context.Background(), executor.Request{Argv: flags.Args(), Cwd: *cwd, Env: set, Redirects: redirected},
		executor.Streams{Stdin: os.Stdin, Stdout: os.Stdout, Stderr: os.Stderr, Signals: relaySignals()})
	if errors.Is(err, executor.ErrLost) {
		return exitCodeError{code: lostExecutorCode}
	}
	if err != nil {
		return err
	}
	if exit.Signal != "" {
		return exitCodeError{code: 128 + signalNumber(exit.Signal)}
	}
	if exit.Code != 0 {
		return exitCodeError{code: exit.Code}
	}
	return nil
}

// variables are the --env values in the order given.
type variables []string

func (set *variables) String() string { return strings.Join(*set, " ") }

func (set *variables) Set(assignment string) error {
	*set = append(*set, assignment)
	return nil
}

// redirects are the --redirect values in the order given, each opened by the executor in the container.
type redirects []executor.Redirect

func (list *redirects) String() string { return fmt.Sprint(*list) }

func (list *redirects) Set(value string) error {
	descriptor, rest, isWhole := strings.Cut(value, ":")
	mode, path, hasPath := strings.Cut(rest, ":")
	number, err := strconv.Atoi(descriptor)
	if !isWhole || !hasPath || err != nil || path == "" {
		return fmt.Errorf("a redirect is DESCRIPTOR:MODE:PATH, not %q", value)
	}
	*list = append(*list, executor.Redirect{Descriptor: number, Mode: mode, Path: path})
	return nil
}

func relaySignals() <-chan string {
	received := make(chan os.Signal, 4)
	names := make(chan string, 4)
	for caught := range relayedSignals {
		signal.Notify(received, caught)
	}
	go func() {
		for caught := range received {
			names <- relayedSignals[caught]
		}
	}()
	return names
}

func signalNumber(name string) int {
	numbers := map[string]syscall.Signal{"INT": syscall.SIGINT, "TERM": syscall.SIGTERM, "HUP": syscall.SIGHUP,
		"QUIT": syscall.SIGQUIT, "KILL": syscall.SIGKILL}
	if number, known := numbers[name]; known {
		return int(number)
	}
	return 0
}
