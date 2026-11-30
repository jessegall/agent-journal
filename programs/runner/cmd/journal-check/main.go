// Command journal-check runs the protected checks of an agent's container, installed at /opt/journal/bin/journal-check.
// "journal-check worktree-clean" exits 0 only when the assigned workspace, /workspace or the one
// JOURNAL_CHECK_WORKSPACE names, has nothing uncommitted; otherwise 1 with a short summary. "journal-check mounts"
// prints each project mounted under /projects with rw or ro, one to a line, as the kernel mounted it.
package main

import (
	"fmt"
	"os"
	"strings"

	"journal-runner/mountcheck"
	"journal-runner/worktreecheck"
)

// workspace is where the assigned workspace is in a helper's container.
const workspace = "/workspace"

// mostProblems is the most problems the check prints.
const mostProblems = 8

func main() {
	if len(os.Args) == 2 && os.Args[1] == "mounts" {
		printMounts()
		return
	}

	if len(os.Args) < 2 || len(os.Args) > 4 || os.Args[1] != "worktree-clean" {
		fmt.Fprintln(os.Stderr, "Usage: journal-check worktree-clean [<checkout> [<branch>]] | journal-check mounts")
		fmt.Fprintln(os.Stderr, "Checks that the assigned workspace has nothing uncommitted. A clean worktree does not prove the committed code is safe.")
		os.Exit(2)
	}

	problems := worktreecheck.Problems(assignedWorkspace(), assignedBranch())
	if len(problems) == 0 {
		fmt.Println("The worktree is clean.")
		return
	}

	if len(problems) > mostProblems {
		problems = problems[:mostProblems]
	}
	fmt.Println(strings.Join(problems, "\n"))
	os.Exit(1)
}

// assignedWorkspace is the checkout the journal named: its argument, else the environment's, else /workspace.
func assignedWorkspace() string {
	if len(os.Args) > 2 && os.Args[2] != "" {
		return os.Args[2]
	}
	if named := os.Getenv("JOURNAL_CHECK_WORKSPACE"); named != "" {
		return named
	}

	return workspace
}

// assignedBranch is the branch the work must sit on: its argument, else the environment's, else any.
func assignedBranch() string {
	if len(os.Args) > 3 {
		return os.Args[3]
	}

	return os.Getenv("JOURNAL_CHECK_BRANCH")
}

// printMounts prints the project mounts of this container from the kernel's mount table.
func printMounts() {
	table, err := os.Open("/proc/self/mountinfo")
	if err != nil {
		fmt.Fprintln(os.Stderr, "The mount table cannot be read:", err)
		os.Exit(1)
	}
	defer table.Close()

	for _, mount := range mountcheck.ProjectMounts(table) {
		fmt.Println(mount.Line())
	}
}
