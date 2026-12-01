package device

import (
	"os"
	"path/filepath"
	"testing"
)

func TestASealedReleaseIsRemovedWhole(t *testing.T) {
	root := filepath.Join(t.TempDir(), "releases")
	sealed := filepath.Join(root, "local-1", "journal", "programs")
	if err := os.MkdirAll(sealed, 0o700); err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(filepath.Join(sealed, "security"), []byte("#!/bin/sh\n"), 0o500); err != nil {
		t.Fatal(err)
	}
	for _, folder := range []string{sealed, filepath.Dir(sealed), filepath.Join(root, "local-1")} {
		if err := os.Chmod(folder, 0o500); err != nil {
			t.Fatal(err)
		}
	}

	if err := RemoveSealedTree(root); err != nil {
		t.Fatal(err)
	}

	if _, err := os.Lstat(root); !os.IsNotExist(err) {
		t.Fatalf("the sealed releases were kept: %v", err)
	}
}
