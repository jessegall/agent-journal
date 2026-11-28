package localsession

import (
	"encoding/json"
	"os"
	"path/filepath"
	"testing"

	"journal-runner/hostapi"
)

func TestAKeptStateFileGetsTheFirstRunAnswersForTheSessionsStartFolderAndKeepsItsOtherFields(t *testing.T) {
	session := plannedSession(t, []string{"{host:PROGRAM_EXECUTABLE}"})
	session.Plan.KeptFiles = []string{"{folder:account}/.claude.json"}
	session.Plan.StateFiles = []hostapi.StateFile{{
		File:   "{folder:account}/.claude.json",
		Fields: `{"hasCompletedOnboarding":true,"theme":"dark","projects":{"{workdir}":{"hasTrustDialogAccepted":true}}}`,
	}}
	kept := KeptFiles{StateFolder: t.TempDir(), BindingID: "binding1"}
	signedIn := filepath.Join(t.TempDir(), ".claude.json")
	if err := os.WriteFile(signedIn, []byte(`{"oauthAccount":{"emailAddress":"owner@example.test"},`+
		`"firstStartTime":1764339000123456789,"theme":"light","projects":{"/elsewhere":{"allowedTools":["Bash"]}}}`), 0o600); err != nil {
		t.Fatal(err)
	}
	if err := kept.Keep([]string{signedIn}); err != nil {
		t.Fatal(err)
	}

	prepared, err := session.Prepare(nil)
	if err != nil {
		t.Fatal(err)
	}
	stateFile := filepath.Join(session.Folder(), "plan", "account", ".claude.json")
	if err := kept.Provide(prepared.KeptFiles); err != nil {
		t.Fatal(err)
	}
	if err := prepared.MergeStateFiles(); err != nil {
		t.Fatal(err)
	}

	content, err := os.ReadFile(stateFile)
	if err != nil {
		t.Fatal(err)
	}
	var state struct {
		OauthAccount   map[string]string         `json:"oauthAccount"`
		FirstStartTime json.Number               `json:"firstStartTime"`
		Onboarded      bool                      `json:"hasCompletedOnboarding"`
		Theme          string                    `json:"theme"`
		Projects       map[string]map[string]any `json:"projects"`
	}
	if err := json.Unmarshal(content, &state); err != nil {
		t.Fatal(err)
	}
	startFolder := filepath.Join(session.Folder(), "start")
	if state.OauthAccount["emailAddress"] != "owner@example.test" || state.FirstStartTime != "1764339000123456789" ||
		!state.Onboarded || state.Theme != "dark" || state.Projects[startFolder]["hasTrustDialogAccepted"] != true ||
		state.Projects["/elsewhere"]["allowedTools"] == nil {
		t.Fatalf("the kept state file was not merged as planned: %s", content)
	}
}
