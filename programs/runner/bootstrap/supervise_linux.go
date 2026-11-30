//go:build linux

package bootstrap

import (
	"bufio"
	"errors"
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"syscall"
	"time"

	"journal-runner/executor"
)

// childFlag marks the init's own re-execution as one of its children, which drops to its user and execs its program.
const childFlag = "--journal-init-child"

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

// selectFolder points /workspace at the start's project, or its scratch folder, before any process starts in it. The
// selection folder is the selector's user's alone, so a child of that user makes the link: neither the program's nor
// the tools user can repoint it, and the init needs no right over its files.
func selectFolder(layout Layout, folder string) error {
	target := filepath.Clean(folder)
	if filepath.Dir(target) != layout.Projects {
		return errors.New("the selected folder is not a project folder")
	}
	selector, err := startChild(selectorRole, []string{target}, nil, nil)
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
		return refuse(arguments[1], runChild(layout, arguments[1], arguments[2:]))
	}

	if len(arguments) >= 1 && strings.HasPrefix(arguments[0], selectPrefix) {
		if err := selectFolder(layout, strings.TrimPrefix(arguments[0], selectPrefix)); err != nil {
			return refuse("init", err)
		}
		arguments = arguments[1:]
	}

	if len(arguments) < 2 || arguments[0] != "--" {
		return refuse("init", errors.New("the program to run is missing: journal-init [--select=<folder>] -- <program>"))
	}

	code, err := supervise(layout, arguments[1:])

	return refuse("init", err, code)
}

// supervise starts the executor, waits until it says it listens, starts the program, drops itself and reaps; it
// ends with the program's code when the program exits, and with 1 when the executor does first.
func supervise(layout Layout, program []string) (int, error) {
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

	executor, err := startChild(executorRole, nil, executorWriting, drainReading)
	if err != nil {
		return 1, err
	}

	if err := waitForExecutor(layout, executorOutput); err != nil {
		return 1, err
	}

	client, err := startChild(programRole, program, nil, nil)
	if err != nil {
		return 1, err
	}

	if err := SupervisorUser.Drop(); err != nil {
		return 1, fmt.Errorf("the init could not drop its own privileges: %w", err)
	}

	return reap(executor.Pid, client.Pid, drainWriting), nil
}

// startChild re-executes the init as a child of the role, with the standard streams and the environment it was given;
// a child given the writing end of a pipe prints its standard output there, a child given the reading end of one reads
// its input from it, and the init closes its own copies.
func startChild(role string, program []string, output *os.File, input *os.File) (*os.Process, error) {
	child := exec.Command("/proc/self/exe", append([]string{childFlag, role}, program...)...)
	child.Stdin, child.Stdout, child.Stderr = os.Stdin, os.Stdout, os.Stderr
	if input != nil {
		child.Stdin = input
	}
	if output != nil {
		child.Stdout = output
	}

	err := child.Start()
	if output != nil {
		output.Close()
	}
	if input != nil {
		input.Close()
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

// runChild drops to the role's user, closes every inherited descriptor and execs the role's program; it returns only
// when a step failed.
func runChild(layout Layout, role string, program []string) error {
	identity, path, arguments, environment, folder, err := childPlan(layout, role, program)
	if err != nil {
		return err
	}

	if err := identity.Drop(); err != nil {
		return err
	}

	if err := closeInherited(); err != nil {
		return fmt.Errorf("closing inherited descriptors failed: %w", err)
	}

	if err := os.Chdir(folder); err != nil {
		return errors.New("entering the working folder failed")
	}

	return syscall.Exec(path, arguments, environment)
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
