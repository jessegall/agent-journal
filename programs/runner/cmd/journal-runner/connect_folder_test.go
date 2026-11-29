package main

import (
	"bytes"
	"errors"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
)

// answering points the confirmation at a file holding the owner's answer, as the terminal would give it.
func answering(t *testing.T, answer string) {
	t.Helper()
	file := filepath.Join(t.TempDir(), "tty")
	if err := os.WriteFile(file, []byte(answer+"\n"), 0o600); err != nil {
		t.Fatal(err)
	}
	earlier := terminalPath
	terminalPath = file
	t.Cleanup(func() { terminalPath = earlier })
}

func gitRepository(t *testing.T) string {
	t.Helper()
	root, err := filepath.EvalSymlinks(t.TempDir())
	if err != nil {
		t.Fatal(err)
	}
	if output, err := exec.Command("git", "-C", root, "init", "-q").CombinedOutput(); err != nil {
		t.Fatalf("git init: %v %s", err, output)
	}
	return root
}

// Run in a folder inside a repository, connect offers the repository's root and says where it was run.
func TestConnectInANestedFolderOffersTheRepositoryRoot(t *testing.T) {
	root := gitRepository(t)
	nested := filepath.Join(root, "src", "app")
	if err := os.MkdirAll(nested, 0o700); err != nil {
		t.Fatal(err)
	}
	answering(t, "yes")

	target, err := resolveTargetFrom(nested)
	if err != nil {
		t.Fatal(err)
	}
	var printed bytes.Buffer
	if err := target.confirm("https://journal.example", &printed); err != nil {
		t.Fatal(err)
	}

	if target.root != root || !strings.Contains(printed.String(), "you ran this in "+nested) ||
		!strings.Contains(printed.String(), "this connects "+root+" to https://journal.example") {
		t.Fatalf("the target is %+v and connect printed %q", target, printed.String())
	}
}

// Anything but yes keeps the line unused: connect stops before it redeems.
func TestDecliningTheFolderKeepsTheLineUnused(t *testing.T) {
	answering(t, "no")
	target, err := resolveTargetFrom(gitRepository(t))
	if err != nil {
		t.Fatal(err)
	}

	if err := target.confirm("https://journal.example", &bytes.Buffer{}); !errors.Is(err, errFolderNotConfirmed) {
		t.Fatalf("declining answered %v", err)
	}
}
