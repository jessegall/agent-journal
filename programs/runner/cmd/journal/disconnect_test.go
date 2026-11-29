package main

import (
	"bytes"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"

	"journal-runner/device"
	"journal-runner/project"
)

// A disconnect of a folder that keeps worktrees keeps the .journal/ ignore rule and names each kept worktree; one
// that keeps none takes the rule out.
func TestADisconnectKeepsTheIgnoreRuleWhileWorktreesAreKept(t *testing.T) {
	for _, keepsWorktree := range []bool{true, false} {
		root := t.TempDir()
		if output, err := exec.Command("git", "-C", root, "init", "-q").CombinedOutput(); err != nil {
			t.Fatalf("git init: %v %s", err, output)
		}
		if err := (project.Folder{Root: root}).SetUp(project.Connection{BindingID: "b1"}); err != nil {
			t.Fatal(err)
		}
		if keepsWorktree {
			if err := os.MkdirAll(filepath.Join(root, ".journal", "worktrees", "env1", "agent1"), 0o700); err != nil {
				t.Fatal(err)
			}
		}
		var printed bytes.Buffer

		if err := (dispatcher{}).forgetIgnoreRule(device.DisconnectRecord{CanonicalRoot: root}, &printed); err != nil {
			t.Fatal(err)
		}

		ignore, _ := os.ReadFile(filepath.Join(root, ".gitignore"))
		hasRule := strings.Contains(string(ignore), ".journal/")
		if hasRule != keepsWorktree || strings.Contains(printed.String(), "agent1") != keepsWorktree {
			t.Fatalf("keeping a worktree %v left the rule %v and printed %q", keepsWorktree, hasRule, printed.String())
		}
	}
}
