package project

import (
	"os"
	"path/filepath"
	"testing"
)

func TestADisconnectedFolderKeepsNoJournalFolderSoItConnectsAgain(t *testing.T) {
	root := t.TempDir()
	journal := filepath.Join(root, ".journal")
	for _, file := range []string{"connection.json", "setup.json"} {
		writeTestFile(t, filepath.Join(journal, file))
	}
	writeTestFile(t, filepath.Join(journal, "sessions", "one"))
	if err := os.Symlink("/elsewhere/bin/journal", filepath.Join(journal, "journal")); err != nil {
		t.Fatal(err)
	}

	if err := (Folder{Root: root}).Disconnect(); err != nil {
		t.Fatal(err)
	}

	if _, err := os.Lstat(journal); !os.IsNotExist(err) {
		t.Fatalf("the folder kept %s after its disconnect: %v", journal, err)
	}
}

func TestADisconnectKeepsWhatItDidNotMakeInTheJournalFolder(t *testing.T) {
	root := t.TempDir()
	kept := filepath.Join(root, ".journal", "worktrees", "one")
	writeTestFile(t, filepath.Join(root, ".journal", "connection.json"))
	writeTestFile(t, kept)

	if err := (Folder{Root: root}).Disconnect(); err != nil {
		t.Fatal(err)
	}

	if _, err := os.Stat(kept); err != nil {
		t.Fatalf("the disconnect removed %s, which it did not make: %v", kept, err)
	}
}

func writeTestFile(t *testing.T, path string) {
	t.Helper()
	if err := os.MkdirAll(filepath.Dir(path), 0o700); err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(path, []byte("{}"), 0o600); err != nil {
		t.Fatal(err)
	}
}
