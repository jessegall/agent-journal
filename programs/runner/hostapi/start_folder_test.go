package hostapi

import (
	"context"
	"os"
	"path/filepath"
	"testing"
	"time"

	"journal-runner/host"
)

func TestProcessMakesItsRequestedStartFolder(t *testing.T) {
	state := t.TempDir()
	queue, err := OpenReportQueue(state, func(ProcessReport) error { return nil })
	if err != nil {
		t.Fatal(err)
	}
	outputs := NewOutputs(state, func(string, Output) error { return nil })
	table := OpenProcessTable(state, host.Containers{}, queue, outputs)
	table.SetStartRoots([]string{state})

	folder := filepath.Join(state, "new", "directory")
	_, err = table.OpenProcess(context.Background(), Instruction{ProcessID: "scratch"}, OpenPlan{
		Type: "pipe", Folder: folder, MakeFolder: true, Argv: []string{"/bin/sh", "-c", "exit 0"},
	})
	if err != nil {
		t.Fatal(err)
	}
	held, err := table.held("scratch")
	if err != nil {
		t.Fatal(err)
	}
	select {
	case <-held.exited:
	case <-time.After(5 * time.Second):
		t.Fatal("the process did not exit")
	}
	entry, err := os.Stat(folder)
	if err != nil {
		t.Fatal(err)
	}
	if !entry.IsDir() || entry.Mode().Perm() != 0o700 {
		t.Fatalf("the start folder has mode %s", entry.Mode())
	}
}

func TestStartFolderCannotLeaveAnAllowedRoot(t *testing.T) {
	base := t.TempDir()
	outside := t.TempDir()
	table := OpenProcessTable(base, host.Containers{}, nil, nil)
	table.SetStartRoots([]string{base})
	link := filepath.Join(base, "link")
	if err := os.Symlink(outside, link); err != nil {
		t.Fatal(err)
	}
	for _, folder := range []string{
		filepath.Join(outside, "new"),
		filepath.Join(link, "new"),
		base + "/../new",
	} {
		if err := table.makeStartFolder(folder); err == nil {
			t.Fatalf("the folder %q was allowed", folder)
		}
	}
}
