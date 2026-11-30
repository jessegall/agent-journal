// Command journal-shell is the shell the journal gives a driver, installed in a container as /opt/journal/shell/bash
// and beside journal-terminal on a host. It parses nothing and runs nothing raw: the command string of each `bash -c`
// call is claimed, exactly as it came, against the reservation the journal's hook made for it, and only the admitted
// plan runs under the journal's supervisor. A command nothing reserved never runs.
package main

import (
	"fmt"
	"os"
	"path/filepath"
	"strings"
	"syscall"

	"journal-runner/hookadapter"
	"journal-runner/runworker"
	"journal-runner/shellbridge"
)

func main() {
	os.Exit(run())
}

func run() int {
	command, err := shellbridge.CommandOf(os.Args[1:])
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-shell:", err)

		return 2
	}

	folder, err := os.Getwd()
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-shell: the working folder is unknown:", err)

		return 2
	}

	// The driver wraps the line its tool call asked for; the bridge claims that line and answers the folder file.
	wrapped := shellbridge.Unwrap(command)
	writeFolderFile(wrapped.FolderFile, folder)

	if socket := os.Getenv("JOURNAL_BRIDGE_SOCKET"); socket != "" {
		return runAdmitted(socket, wrapped.Line, folder)
	}

	return runContained(wrapped.Line, folder)
}

// writeFolderFile answers the driver's wrapper where the line runs, as its own `pwd -P` would have: a supervised run
// never moves the driver's shell, so that is the folder it was called in.
func writeFolderFile(file string, folder string) {
	if file == "" {
		return
	}
	physical, err := filepath.EvalSymlinks(folder)
	if err != nil {
		physical = folder
	}
	_ = os.WriteFile(file, []byte(physical+"\n"), 0o600)
}

// runContained is the container's bridge: the agent host claims the admission reserved for this exact command and
// folder and runs it under the journal's supervisor, sending its output and exit code back here.
func runContained(command string, folder string) int {
	request := runworker.BridgeRequest{Command: command, Cwd: folder, Dialect: "bash", Grant: journalVariables()}
	exit, err := runworker.RunAdmitted(hookadapter.ContainerBridge, request, os.Stdout, os.Stderr)
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-shell:", err)

		return 126
	}

	return exit
}

// journalVariables are the start's own JOURNAL_ variables, its grant among them, which the supervisor runs with.
func journalVariables() []string {
	variables := []string{}
	for _, variable := range os.Environ() {
		if strings.HasPrefix(variable, "JOURNAL_") {
			variables = append(variables, variable)
		}
	}

	return variables
}

// runAdmitted is the host bridge: it claims the admission the journal reserved for this exact command and folder,
// then becomes the journal's supervised run of it, so the terminal, signals and exit code are the run's own. A
// command nothing reserved never runs.
func runAdmitted(socket string, command string, folder string) int {
	admission, err := runworker.ClaimAdmission(socket, runworker.ClaimRequest{Command: command, Cwd: folder, Dialect: "bash"})
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-shell:", err)

		return 126
	}

	self, err := os.Executable()
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-shell:", err)

		return 126
	}

	journal := filepath.Join(filepath.Dir(self), "journal")
	err = syscall.Exec(journal, []string{journal, "process", "run", "--admission", admission}, os.Environ())
	fmt.Fprintln(os.Stderr, "journal-shell: the journal could not run the admitted command:", err)

	return 126
}
