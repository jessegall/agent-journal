package hostapi

import (
	"testing"

	"journal-runner/host"
)

// A mount record as the journal sends it, with its subpath or with none, is read strictly into the host's mount.
func TestAMountRecordsSubpathAsTheJournalSendsItIsReadStrictly(t *testing.T) {
	body := []byte(`[{"type":"volume","target":"/workspace","isWritable":true,"subpath":"project","source":"journal-p1"},` +
		`{"type":"bind","target":"/home","isWritable":false,"subpath":null,"source":"/Users/owner"}]`)

	mounts, err := ReadWirePayload[[]host.ContainerMount](body)
	if err != nil {
		t.Fatal(err)
	}
	if len(mounts) != 2 || mounts[0].Subpath == nil || *mounts[0].Subpath != "project" || mounts[1].Subpath != nil {
		t.Fatalf("the mount records were read as %+v", mounts)
	}
}
