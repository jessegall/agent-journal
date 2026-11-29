//go:build linux

package gitview

import (
	"context"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
)

// mountedCheckout is a worktree of a repository whose .git names the mounted view, as a writer's container sees it.
func mountedCheckout(t *testing.T) (root, checkout, mountPoint string) {
	t.Helper()
	if _, err := os.Stat("/dev/fuse"); err != nil {
		t.Skip("this machine has no FUSE device")
	}
	if _, err := exec.LookPath("fusermount3"); err != nil {
		if _, err := exec.LookPath("fusermount"); err != nil {
			t.Skip("this machine has no fusermount")
		}
	}
	root = repository(t)
	checkout = filepath.Join(t.TempDir(), "checkout")
	gitIn(t, root, "worktree", "add", "-q", "-b", "journal/01JENV/01JAGENT", checkout)
	state := t.TempDir()
	admin := strings.TrimPrefix(readText(t, filepath.Join(checkout, ".git")), "gitdir: ")
	copyFile(t, filepath.Join(admin, "index"), filepath.Join(state, "index"))

	ctx := context.Background()
	opened, err := OpenRepository(ctx, filepath.Join(root, ".git"))
	if err != nil {
		t.Fatal(err)
	}
	view, err := NewView(ctx, opened, assignedBranch, checkout, state)
	if err != nil {
		t.Fatal(err)
	}
	mountPoint = t.TempDir()
	server, err := Serve(mountPoint, view)
	if err != nil {
		t.Skipf("the view could not be mounted here: %v", err)
	}
	t.Cleanup(func() { _ = server.Unmount() })
	if err := os.WriteFile(filepath.Join(checkout, ".git"), []byte("gitdir: "+mountPoint+"\n"), 0o600); err != nil {
		t.Fatal(err)
	}
	return root, checkout, mountPoint
}

// Native Git stages and commits through the view onto the assigned branch only.
func TestNativeGitCommitsThroughTheViewOntoItsAssignedBranch(t *testing.T) {
	root, checkout, _ := mountedCheckout(t)
	before := gitIn(t, root, "rev-parse", "main")
	if err := os.WriteFile(filepath.Join(checkout, "work.md"), []byte("done\n"), 0o600); err != nil {
		t.Fatal(err)
	}

	gitIn(t, checkout, "add", "work.md")
	gitIn(t, checkout, "commit", "-q", "-m", "Work.")

	tip := gitIn(t, root, "rev-parse", assignedBranch)
	if gitIn(t, root, "show", tip+":work.md") != "done" || gitIn(t, root, "rev-parse", "main") != before {
		t.Fatalf("the commit did not land on the assigned branch only")
	}
	if status := gitIn(t, checkout, "status", "--porcelain"); status != "" {
		t.Fatalf("the checkout is not clean after its commit: %q", status)
	}
}

// Another ref, the configuration and the hooks cannot be written through the view.
func TestTheViewRefusesAnotherRefTheConfigurationAndHooks(t *testing.T) {
	root, checkout, mountPoint := mountedCheckout(t)
	main := gitIn(t, root, "rev-parse", "main")
	other := exec.Command("git", "-C", checkout, "update-ref", "refs/heads/main", gitIn(t, root, "rev-parse", assignedBranch+"^{tree}"))
	if other.Run() == nil {
		t.Fatal("another ref was updated through the view")
	}
	if err := os.WriteFile(filepath.Join(mountPoint, "common", "config"), []byte("[core]\n"), 0o600); err == nil {
		t.Fatal("the configuration was written through the view")
	}
	if err := os.WriteFile(filepath.Join(mountPoint, "common", "hooks", "pre-commit"), []byte("#!/bin/sh\n"), 0o700); err == nil {
		t.Fatal("a hook was written through the view")
	}
	if gitIn(t, root, "rev-parse", "main") != main {
		t.Fatal("main moved")
	}
}

func readText(t *testing.T, path string) string {
	t.Helper()
	content, err := os.ReadFile(path)
	if err != nil {
		t.Fatal(err)
	}
	return strings.TrimSpace(string(content))
}

func copyFile(t *testing.T, from, to string) {
	t.Helper()
	content, err := os.ReadFile(from)
	if err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(to, content, 0o600); err != nil {
		t.Fatal(err)
	}
}
