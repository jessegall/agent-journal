package hostapi

import (
	"errors"
	"os"
	"path/filepath"
	"testing"
)

func TestAHostProcessHasItsStateFileMergedForTheFolderItStartsIn(t *testing.T) {
	state, account, work := t.TempDir(), t.TempDir(), t.TempDir()
	stateFile := filepath.Join(account, ".claude.json")
	if err := os.WriteFile(stateFile, []byte(`{"userID":"u1","projects":{"/other":{"hasTrustDialogAccepted":false}}}`), 0o600); err != nil {
		t.Fatal(err)
	}
	plan := OpenPlan{SpoolBytes: 1 << 20, DrainMs: 5000, ExitLogLines: 20, ExitLogBytes: 4096, Folder: work,
		StateFiles: []StateFile{{File: stateFile, Fields: `{"theme":"dark","projects":{"{workdir}":{"hasTrustDialogAccepted":true}}}`}},
	}

	if _, err := writePlanFiles(state, "p1", plan, nil); err != nil {
		t.Fatal(err)
	}

	content, _ := os.ReadFile(stateFile)
	wanted := `{"projects":{"/other":{"hasTrustDialogAccepted":false},"` + work + `":{"hasTrustDialogAccepted":true}},` +
		`"theme":"dark","userID":"u1"}`
	if string(content) != wanted {
		t.Fatalf("the state file was merged as %s", content)
	}
}

func TestAStateFileInAPlanFolderIsFilledInAndAPathThatIsNotFullIsRefused(t *testing.T) {
	work := t.TempDir()
	plan := OpenPlan{Folders: []string{"account"}, StateFiles: []StateFile{{File: "{folder:account}/.claude.json", Fields: `{"theme":"dark"}`}}}

	filled, err := PrepareOpenPlan(filepath.Join(t.TempDir(), "plan"), plan, nil)
	if err != nil {
		t.Fatal(err)
	}
	if err := MergeStateFiles(filled.StateFiles, work); err != nil {
		t.Fatal(err)
	}
	if content, _ := os.ReadFile(filled.StateFiles[0].File); string(content) != `{"theme":"dark"}` ||
		plan.StateFiles[0].File != "{folder:account}/.claude.json" {
		t.Fatalf("the state file was not made in its folder, or the plan's own entry changed: %s %+v", content, plan)
	}

	var refusal RefusalError
	if err := MergeStateFiles([]StateFile{{File: "account/.claude.json", Fields: `{}`}}, work); !errors.As(err, &refusal) {
		t.Fatalf("a path that is not full was not refused: %v", err)
	}
}

func TestAPlansStateFilesAsTheJournalSendsThemAreReadStrictlyAndMerged(t *testing.T) {
	body := []byte(`{"folders":["account"],"state_files":[{"file":"{folder:account}/.claude.json",` +
		`"fields":"{\"hasCompletedOnboarding\":true,\"projects\":{\"{workdir}\":{\"hasTrustDialogAccepted\":true}}}"}]}`)
	plan, err := ReadWirePayload[OpenPlan](body)
	if err != nil {
		t.Fatal(err)
	}

	filled, err := PrepareOpenPlan(filepath.Join(t.TempDir(), "plan"), plan, nil)
	if err != nil {
		t.Fatal(err)
	}
	if err := MergeStateFiles(filled.StateFiles, "/work/start"); err != nil {
		t.Fatal(err)
	}

	content, _ := os.ReadFile(filled.StateFiles[0].File)
	if string(content) != `{"hasCompletedOnboarding":true,"projects":{"/work/start":{"hasTrustDialogAccepted":true}}}` {
		t.Fatalf("the journal's state file was merged as %s", content)
	}
}
