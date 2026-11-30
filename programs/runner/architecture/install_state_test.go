package architecture

import (
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
)

func TestTheRelayInstallerWritesItsProgramListInTheInstallationState(t *testing.T) {
	script, err := os.ReadFile(filepath.Join("..", "scripts", "install-relay.sh"))
	if err != nil {
		t.Fatal(err)
	}
	if !strings.Contains(string(script), `--into-root "$state_folder" --state "$state_folder"`) {
		t.Fatal("install-release must keep its program list in the same state folder as the release")
	}
}

func TestTheRelayInstallerLeavesAnotherJournalCommandOnPath(t *testing.T) {
	script, err := os.ReadFile(filepath.Join("..", "scripts", "install-relay.sh"))
	if err != nil {
		t.Fatal(err)
	}
	functions, _, found := strings.Cut(string(script), "\nif [ \"${1:-}\" = --for-recording ]; then")
	if !found {
		t.Fatal("installer entry point was not found")
	}

	folder := t.TempDir()
	winner := filepath.Join(folder, "journal")
	if err := os.Symlink("/bin/sh", winner); err != nil {
		t.Fatal(err)
	}
	project := filepath.Join(folder, "project")
	if err := os.MkdirAll(filepath.Join(project, ".journal"), 0700); err != nil {
		t.Fatal(err)
	}
	dispatcher := filepath.Join(folder, "release", "bin", "journal")
	command := exec.Command("/bin/sh", "-ec", functions+`
placement=$(find_command_placement)
place_command "$placement" "$2" "$1"
notify_connected 0 "$2" "$placement"
`, "sh", project, dispatcher)
	command.Env = append(os.Environ(), "HOME="+folder, "PATH="+folder+":/usr/bin:/bin")
	output, err := command.CombinedOutput()
	if err != nil {
		t.Fatalf("place the command: %v\n%s", err, output)
	}
	if !strings.Contains(string(output), "./.journal/journal status") {
		t.Fatalf("the installer did not name the folder command: %s", output)
	}
	if target, err := os.Readlink(winner); err != nil || target != "/bin/sh" {
		t.Fatalf("the command on PATH changed: %q, %v", target, err)
	}
	if target, err := os.Readlink(filepath.Join(project, ".journal", "journal")); err != nil || target != dispatcher {
		t.Fatalf("the folder command does not point to the dispatcher: %q, %v", target, err)
	}
}
