package gitview

import (
	"errors"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
)

// repository is a fresh repository with one commit on branch main.
func repository(t *testing.T) string {
	t.Helper()
	folder, err := filepath.EvalSymlinks(t.TempDir())
	if err != nil {
		t.Fatal(err)
	}
	run(t, folder, "init", "-q", "-b", "main")
	if err := os.WriteFile(filepath.Join(folder, "notes.md"), []byte("first"), 0o600); err != nil {
		t.Fatal(err)
	}
	run(t, folder, "add", "notes.md")
	run(t, folder, "commit", "-q", "-m", "First.")
	return folder
}

func run(t *testing.T, folder string, arguments ...string) {
	t.Helper()
	command := exec.Command("git", append([]string{"-C", folder, "-c", "user.name=Test", "-c", "user.email=test@example.com"}, arguments...)...)
	if output, err := command.CombinedOutput(); err != nil {
		t.Fatalf("git %v: %v: %s", arguments, err, output)
	}
}

func TestAPlainRepositoryIsEligible(t *testing.T) {
	if err := Eligibility(repository(t)); err != nil {
		t.Fatal(err)
	}
}

// A repository that borrows objects, includes configuration or runs filters is refused with its reason.
func TestARepositoryNeedingMoreThanTheViewServesIsRefusedWithItsReason(t *testing.T) {
	cases := map[string]func(t *testing.T, root string){
		"it borrows objects from another repository": func(t *testing.T, root string) {
			alternates := filepath.Join(root, ".git", "objects", "info", "alternates")
			if err := os.WriteFile(alternates, []byte("/elsewhere/objects\n"), 0o600); err != nil {
				t.Fatal(err)
			}
		},
		"it includes other configuration files": func(t *testing.T, root string) {
			run(t, root, "config", "include.path", "/etc/elsewhere")
		},
		"it runs filter programs on its files": func(t *testing.T, root string) {
			run(t, root, "config", "filter.lfs.smudge", "git-lfs smudge %f")
		},
	}
	for reason, change := range cases {
		root := repository(t)
		change(t, root)
		var refusal Ineligible
		if err := Eligibility(root); !errors.As(err, &refusal) || refusal.Reason != reason {
			t.Errorf("wanted the refusal %q, got %v", reason, err)
		}
	}
}

func TestAFolderInsideARepositoryOrAPlainFolderIsRefused(t *testing.T) {
	root := repository(t)
	inside := filepath.Join(root, "inside")
	if err := os.Mkdir(inside, 0o700); err != nil {
		t.Fatal(err)
	}
	for _, folder := range []string{inside, t.TempDir()} {
		var refusal Ineligible
		if err := Eligibility(folder); !errors.As(err, &refusal) {
			t.Errorf("%s was not refused: %v", folder, err)
		}
	}
}

// The fixed configuration keeps the repository's format and turns hooks, the file monitor and reflogs off.
func TestTheViewsConfigurationKeepsTheFormatAndTurnsProgramsOff(t *testing.T) {
	root := repository(t)
	run(t, root, "config", "core.hooksPath", "/opt/hooks")

	configuration, err := Configuration(root)
	if err != nil {
		t.Fatal(err)
	}
	for _, wanted := range []string{"repositoryformatversion = 0", "hooksPath = /dev/null", "logAllRefUpdates = false"} {
		if !strings.Contains(configuration, wanted) {
			t.Errorf("the configuration lacks %q:\n%s", wanted, configuration)
		}
	}
	if strings.Contains(configuration, "/opt/hooks") {
		t.Errorf("the repository's own hooks reached the view:\n%s", configuration)
	}
}
