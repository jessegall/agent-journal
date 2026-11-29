package project

import (
	"errors"
	"os"
	"os/exec"
	"path/filepath"
	"testing"
)

func gitRepository(t *testing.T) string {
	t.Helper()
	root, err := filepath.EvalSymlinks(t.TempDir())
	if err != nil {
		t.Fatal(err)
	}
	root = filepath.Join(root, "shop")
	if err := os.Mkdir(root, 0o700); err != nil {
		t.Fatal(err)
	}
	if output, err := exec.Command("git", "-C", root, "init", "-q").CombinedOutput(); err != nil {
		t.Fatalf("git init: %v %s", err, output)
	}
	return root
}

// The root's identity holds while it is the same folder; a folder swapped in under its path is refused.
func TestARootReplacedUnderItsPathIsRefused(t *testing.T) {
	root := gitRepository(t)
	identity, err := IdentityOfRoot(root)
	if err != nil {
		t.Fatal(err)
	}
	folder := Folder{Root: root}
	if err := folder.AssertSameRoot(identity.String()); err != nil {
		t.Fatalf("the same root was refused: %v", err)
	}

	if err := os.Rename(root, root+"-moved"); err != nil {
		t.Fatal(err)
	}
	if err := os.Mkdir(root, 0o700); err != nil {
		t.Fatal(err)
	}
	if err := folder.AssertSameRoot(identity.String()); !errors.Is(err, ErrRootReplaced) {
		t.Fatalf("a replaced root answered %v", err)
	}
	if err := folder.SetUp(Connection{BindingID: "b1", RootIdentity: identity.String()}); !errors.Is(err, ErrRootReplaced) {
		t.Fatalf("setup on a replaced root answered %v", err)
	}
}

// A .journal that is a link, or that Git tracks, is refused before setup writes anything.
func TestALinkedOrTrackedJournalFolderIsRefused(t *testing.T) {
	linked := gitRepository(t)
	if err := os.Symlink(t.TempDir(), filepath.Join(linked, ".journal")); err != nil {
		t.Fatal(err)
	}
	if err := (Folder{Root: linked}).SetUp(Connection{BindingID: "b1"}); !errors.Is(err, ErrJournalFolderUnsafe) {
		t.Fatalf("a linked .journal answered %v", err)
	}

	tracked := gitRepository(t)
	if err := os.MkdirAll(filepath.Join(tracked, ".journal"), 0o700); err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(filepath.Join(tracked, ".journal", "notes.md"), []byte("mine"), 0o600); err != nil {
		t.Fatal(err)
	}
	if output, err := exec.Command("git", "-C", tracked, "add", "-f", ".journal/notes.md").CombinedOutput(); err != nil {
		t.Fatalf("git add: %v %s", err, output)
	}
	if err := (Folder{Root: tracked}).SetUp(Connection{BindingID: "b1"}); !errors.Is(err, ErrJournalFolderUnsafe) {
		t.Fatalf("a tracked .journal answered %v", err)
	}
}

// Worktrees kept under .journal/worktrees are named, by environment and agent.
func TestKeptWorktreesAreNamed(t *testing.T) {
	root := gitRepository(t)
	kept := filepath.Join(root, ".journal", "worktrees", "env1", "agent1")
	if err := os.MkdirAll(kept, 0o700); err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(filepath.Join(root, ".journal", "worktrees", "env1", "agent1.receipt"), nil, 0o600); err != nil {
		t.Fatal(err)
	}

	retained := Folder{Root: root}.RetainedWorktrees()
	if len(retained) != 1 || retained[0] != kept {
		t.Fatalf("the kept worktrees are %v", retained)
	}
}
