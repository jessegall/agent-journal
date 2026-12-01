package release

import (
	"path/filepath"
	"testing"
)

func TestAReleaseFolderIsNamedForItsVersionAndProgramList(t *testing.T) {
	first := InstallationFolder("/home/me/.journal-runner", "6.1.0", []byte(`{"drivers":[]}`))
	same := InstallationFolder("/home/me/.journal-runner", "6.1.0", []byte(`{"drivers":[]}`))
	changed := InstallationFolder("/home/me/.journal-runner", "6.1.0", []byte(`{"drivers":[{"name":"x"}]}`))

	if filepath.Dir(first) != "/home/me/.journal-runner/releases" || len(filepath.Base(first)) != len("6.1.0-")+8 {
		t.Fatalf("the folder %s is not releases/<version>-<8 hex>", first)
	}
	if first != same || first == changed {
		t.Fatalf("the same list named %s and %s, a changed list %s", first, same, changed)
	}
}

// A relay reports the version it was sealed for, the release the journal published, never its folder's digest.
func TestAnInstallationFolderNamesTheVersionItWasSealedFor(t *testing.T) {
	folder := InstallationFolder("/home/me/.journal-runner", "local-20261201021351", []byte(`{"drivers":[]}`))

	if version := InstallationVersion(folder); version != "local-20261201021351" {
		t.Fatalf("the folder %s names version %s; want local-20261201021351", folder, version)
	}
}
