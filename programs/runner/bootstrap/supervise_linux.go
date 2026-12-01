//go:build linux

package bootstrap

import (
	"bufio"
	"errors"
	"fmt"
	"io"
	"os"
	"os/exec"
	"os/signal"
	"path/filepath"
	"strings"
	"syscall"
	"time"

	"journal-runner/executor"
)

// childFlag marks the init's own re-execution as one of its children, which drops to its user and execs its program.
const childFlag = "--journal-init-child"

// controlDescriptor is where the program's relay finds the reading end of the init's control pipe.
const controlDescriptor = 3

// relayedSignals are the signals the init catches and passes on to the program alone: the host interrupts or stops a
// program by signalling the container, and the init and the executor live on so a run in custody finishes.
var relayedSignals = []os.Signal{syscall.SIGINT, syscall.SIGTERM, syscall.SIGHUP}

// The roles a child of the init plays.
const (
	executorRole = "executor"
	programRole  = "program"
	selectorRole = "selector"
)

// Layout is where the init finds the executor, the executor's socket, the workspace and the tools user's home, and
// the selection /workspace points through.
type Layout struct {
	Executor   string
	Workspace  string
	Selection  string
	Projects   string
	ToolsHome  string
	SocketWait time.Duration
}

// ContainerLayout is the layout inside a protected-account container.
var ContainerLayout = Layout{
	Executor: "/opt/journal/bin/journal-exec", Workspace: "/workspace", Selection: "/run/journal-selection",
	Projects: "/projects", ToolsHome: "/home/journal-tools", SocketWait: 10 * time.Second,
}

// selectPrefix names the project folder /workspace points at first: journal-init --select=<folder> -- <program>.
const selectPrefix = "--select="

// readFilePrefix names a file the program's relay opens for the program to read, as the first descriptor after its
// standard streams and so on in order, such as an account's token, which then passes through no argument or variable.
const readFilePrefix = "--read-file="

// selectFolder points /workspace at the start's project, or its scratch folder, before any process starts in it. The
// selection folder is the selector's user's alone, so a child of that user makes the link: neither the program's nor
// the tools user can repoint it, and the init needs no right over its files.
func selectFolder(layout Layout, folder string) error {
	target := filepath.Clean(folder)
	if filepath.Dir(target) != layout.Projects {
		return errors.New("the selected folder is not a project folder")
	}
	selector, err := startChild(selectorRole, []string{target}, childFiles{})
	if err != nil {
		return err
	}
	state, err := selector.Wait()
	if err != nil || !state.Success() {
		return errors.New("pointing the workspace at its project failed")
	}
	return nil
}

// linkSelection is the selector's own step: as its user, point the selection at the target, replacing what it held.
func linkSelection(layout Layout, target string) error {
	if err := SelectorUser.Drop(); err != nil {
		return err
	}
	current := filepath.Join(layout.Selection, "current")
	_ = os.Remove(current)
	if err := os.Symlink(target, current); err != nil {
		return fmt.Errorf("pointing the workspace at its project failed: %w", err)
	}
	return nil
}

// Main runs the init, `journal-init -- <program argv>`, or one of its children, and answers the exit code. A failed
// step prints one reason line, never the environment or the program's arguments.
func Main(layout Layout, arguments []string) int {
	if len(arguments) == 3 && arguments[0] == childFlag && arguments[1] == selectorRole {
		return refuse(selectorRole, linkSelection(layout, arguments[2]))
	}

	if len(arguments) >= 2 && arguments[0] == childFlag {
		code, err := runChild(layout, arguments[1], arguments[2:])

		return refuse(arguments[1], err, code)
	}

	if len(arguments) >= 1 && strings.HasPrefix(arguments[0], selectPrefix) {
		if err := selectFolder(layout, strings.TrimPrefix(arguments[0], selectPrefix)); err != nil {
			return refuse("init", err)
		}
		arguments = arguments[1:]
	}

	var readPaths []string
	for len(arguments) >= 1 && strings.HasPrefix(arguments[0], readFilePrefix) {
		readPaths = append(readPaths, strings.TrimPrefix(arguments[0], readFilePrefix))
		arguments = arguments[1:]
	}

	if len(arguments) < 2 || arguments[0] != "--" {
		return refuse("init", errors.New(
			"the program to run is missing: journal-init [--select=<folder>] [--read-file=<file>]... -- <program>",
		))
	}

	code, err := supervise(layout, arguments[1:], readPaths)

	return refuse("init", err, code)
}

// supervise starts the executor, waits until it says it listens, starts the program, drops itself and reaps; it
// ends with the program's code when the program exits, and with 1 when the executor does first. Each relayed signal
// the container gets goes to the program through the control pipe.
func supervise(layout Layout, program []string, readPaths []string) (int, error) {
	signals := make(chan os.Signal, len(relayedSignals))
	signal.Notify(signals, relayedSignals...)

	controlReading, controlWriting, err := os.Pipe()
	if err != nil {
		return 1, fmt.Errorf("making the program's control pipe failed: %w", err)
	}

	executorOutput, executorWriting, err := os.Pipe()
	if err != nil {
		return 1, fmt.Errorf("making the executor's output pipe failed: %w", err)
	}

	// The executor's input stays open while the program lives; the init closes it when the program ends, so the
	// executor drains: a closed pipe reaches it whatever user each runs as, where a signal would not.
	drainReading, drainWriting, err := os.Pipe()
	if err != nil {
		return 1, fmt.Errorf("making the executor's drain pipe failed: %w", err)
	}

	executor, err := startChild(executorRole, nil, childFiles{output: executorWriting, input: drainReading})
	if err != nil {
		return 1, err
	}

	if err := waitForExecutor(layout, executorOutput); err != nil {
		return 1, err
	}

	relayed := program
	for index := len(readPaths) - 1; index >= 0; index-- {
		relayed = append([]string{readFilePrefix + readPaths[index]}, relayed...)
	}
	client, err := startChild(programRole, relayed, childFiles{control: controlReading})
	if err != nil {
		return 1, err
	}
	go passSignals(signals, controlWriting)

	if err := SupervisorUser.Drop(); err != nil {
		return 1, fmt.Errorf("the init could not drop its own privileges: %w", err)
	}

	return reap(executor.Pid, client.Pid, drainWriting), nil
}

// childFiles are the pipe ends a child gets in place of the init's streams: its standard output, its input, and the
// control pipe the program's relay reads signals from.
type childFiles struct {
	output  *os.File
	input   *os.File
	control *os.File
}

// startChild re-executes the init as a child of the role, with the standard streams and the environment it was given;
// a child given the writing end of a pipe prints its standard output there, a child given the reading end of one reads
// its input from it, the program's relay gets the control pipe, and the init closes its own copies.
func startChild(role string, program []string, files childFiles) (*os.Process, error) {
	child := exec.Command("/proc/self/exe", append([]string{childFlag, role}, program...)...)
	child.Stdin, child.Stdout, child.Stderr = os.Stdin, os.Stdout, os.Stderr
	if files.input != nil {
		child.Stdin = files.input
	}
	if files.output != nil {
		child.Stdout = files.output
	}
	if files.control != nil {
		child.ExtraFiles = []*os.File{files.control}
	}

	err := child.Start()
	for _, file := range []*os.File{files.output, files.input, files.control} {
		if file != nil {
			file.Close()
		}
	}
	if err != nil {
		return nil, fmt.Errorf("starting the %s failed: %w", role, err)
	}

	return child.Process, nil
}

// waitForExecutor waits until the executor prints that its socket listens, and keeps whatever else it prints off the
// program's streams, as host protocol 1 says of journal-init.
func waitForExecutor(layout Layout, output *os.File) error {
	ready := make(chan bool, 1)
	lines := bufio.NewScanner(output)
	go func() {
		listening := false
		for lines.Scan() {
			if !listening && lines.Text() == executor.ReadyLine {
				listening = true
				ready <- true
				continue
			}
		}
		if !listening {
			ready <- false
		}
	}()

	select {
	case listening := <-ready:
		if !listening {
			return errors.New("the executor ended before its socket listened")
		}
		return nil
	case <-time.After(layout.SocketWait):
		return errors.New("the executor's socket did not listen in time")
	}
}

// reap waits on every child, the orphans the container's processes leave included. When the program ends, the
// executor's drain pipe is closed, so a run in custody finishes, and the init ends with the program's code once the
// executor has ended; an executor that ends first ends the init with 1.
func reap(executor, program int, drain *os.File) int {
	programCode := -1
	for {
		var status syscall.WaitStatus
		pid, err := syscall.Wait4(-1, &status, 0, nil)
		if errors.Is(err, syscall.EINTR) {
			continue
		}
		if err != nil {
			return 1
		}

		switch pid {
		case program:
			programCode = exitCodeOf(status)
			_ = drain.Close()
		case executor:
			if programCode < 0 {
				return 1
			}
			return programCode
		}
	}
}

// exitCodeOf is the code a shell reports for the status: the exit code, or 128 and the signal.
func exitCodeOf(status syscall.WaitStatus) int {
	if status.Signaled() {
		return 128 + int(status.Signal())
	}

	return status.ExitStatus()
}

// runChild drops to the role's user, closes every inherited descriptor and execs the role's program; the program's
// child stays as its relay instead and answers the program's exit code. It answers an error when a step failed.
func runChild(layout Layout, role string, program []string) (int, error) {
	readPaths, program := readPathsOf(role, program)

	identity, path, arguments, environment, folder, err := childPlan(layout, role, program)
	if err != nil {
		return 1, err
	}

	if err := identity.Drop(); err != nil {
		return 1, err
	}

	if err := closeInherited(controlDescriptor); err != nil {
		return 1, fmt.Errorf("closing inherited descriptors failed: %w", err)
	}

	if err := os.Chdir(folder); err != nil {
		return 1, errors.New("entering the working folder failed")
	}

	if role == programRole {
		// The relay opens the files as the program's own user, the owner of the account folder they sit in.
		reads, err := openReadFiles(readPaths)
		if err != nil {
			return 1, err
		}

		return runRelayed(path, arguments, environment, os.NewFile(controlDescriptor, "control"), reads)
	}

	return 1, syscall.Exec(path, arguments, environment)
}

// runRelayed starts the program as the relay's own child, passes it each signal the init writes to the control pipe,
// and answers its exit code. The relay runs as the program's user, so it may signal the program where the dropped
// init may not; a relayed signal it gets itself was already the program's too, so it lets it pass.
func runRelayed(
	path string,
	arguments []string,
	environment []string,
	control *os.File,
	reads []*os.File,
) (int, error) {
	signal.Notify(make(chan os.Signal, 1), relayedSignals...)

	program := &exec.Cmd{Path: path, Args: arguments, Env: environment, Stdin: os.Stdin, Stdout: os.Stdout,
		Stderr: os.Stderr, ExtraFiles: reads}
	if err := program.Start(); err != nil {
		return 1, errors.New("starting the program failed")
	}
	go relayControl(control, program.Process)

	_ = program.Wait()

	return exitCodeOf(program.ProcessState.Sys().(syscall.WaitStatus)), nil
}

// relayControl sends the program each signal the init writes to the control pipe, one byte a signal, until it closes.
func relayControl(control io.Reader, program *os.Process) {
	number := make([]byte, 1)
	for {
		if _, err := control.Read(number); err != nil {
			return
		}
		_ = program.Signal(syscall.Signal(number[0]))
	}
}

// passSignals writes each signal the init caught to the control pipe, as the byte of its number.
func passSignals(signals <-chan os.Signal, control *os.File) {
	for caught := range signals {
		_, _ = control.Write([]byte{byte(caught.(syscall.Signal))})
	}
}

// childPlan is who the role runs as, what it execs, with which arguments and environment, and where.
func childPlan(layout Layout, role string, program []string) (Identity, string, []string, []string, string, error) {
	switch role {
	case executorRole:
		environment := []string{"PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin",
			"HOME=" + layout.ToolsHome, "LANG=C.UTF-8"}

		return ExecutorUser, layout.Executor, []string{layout.Executor}, environment, "/", nil
	case programRole:
		if len(program) == 0 {
			return Identity{}, "", nil, nil, "", errors.New("the program to run is missing")
		}

		path, err := exec.LookPath(program[0])
		if err != nil {
			return Identity{}, "", nil, nil, "", errors.New("the program could not be found")
		}

		return ProgramUser, path, program, os.Environ(), programFolder(layout), nil
	}

	return Identity{}, "", nil, nil, "", errors.New("the child role is unknown")
}

// refuse prints the one reason line of a failed step and answers the exit code: the given one, or 1 on a failure.
func refuse(role string, err error, code ...int) int {
	if err != nil {
		fmt.Fprintf(os.Stderr, "journal-init: %s: %v\n", role, err)
		return 1
	}

	if len(code) > 0 {
		return code[0]
	}

	return 0
}

// programFolder is where the program starts: /workspace once the init pointed it at a project, and the root when the
// init was given no selection, as a check of the image is, so there is no workspace to enter.
func programFolder(layout Layout) string {
	if _, err := os.Stat(layout.Workspace); err != nil {
		return "/"
	}

	return layout.Workspace
}

// openReadFiles opens each file the program reads, in order; when one fails, those already open are closed.
func openReadFiles(paths []string) ([]*os.File, error) {
	files := make([]*os.File, 0, len(paths))
	for _, path := range paths {
		file, err := os.Open(path)
		if err != nil {
			for _, opened := range files {
				opened.Close()
			}

			return nil, errors.New("a file the program reads could not be opened")
		}
		files = append(files, file)
	}

	return files, nil
}

// readPathsOf takes the files the program's relay opens off the front of its arguments; other roles have none.
func readPathsOf(role string, program []string) ([]string, []string) {
	var paths []string
	for role == programRole && len(program) > 0 && strings.HasPrefix(program[0], readFilePrefix) {
		paths = append(paths, strings.TrimPrefix(program[0], readFilePrefix))
		program = program[1:]
	}

	return paths, program
}
