//go:build mock

package main

import (
	"context"
	"encoding/base64"
	"encoding/json"
	"net/http"
	"os"
	"strings"
	"testing"
	"time"

	"journal-runner/client"
	"journal-runner/dockermock"
	"journal-runner/host"
	"journal-runner/hostapi"
	"journal-runner/hostapitest"
	"journal-runner/recorded"
	"journal-runner/recording"
)

// replayDeadline is the longest a recorded scenario may take to play through the host whole.
const replayDeadline = 30 * time.Second

// recordedRules are the container rules of the host the scenario was recorded on, as its recorded plans show them: the
// data folder every daemon bind comes from and the installation name every volume starts with; the images it may run
// come from the recorded allow order, as on a host that starts.
func recordedRules(t *testing.T, scenario recorded.Scenario) host.ContainerRules {
	t.Helper()
	manifests := recordedManifests(t, scenario)
	sources := []string{}
	installation := ""
	for _, manifest := range manifests {
		for _, mount := range manifest.Mounts {
			switch mount.Type {
			case host.MountDaemonBind:
				sources = append(sources, mount.Source)
			case host.MountVolume:
				installation, _, _ = strings.Cut(mount.Source, "-")
			}
		}
	}
	return host.ContainerRules{Arrangement: host.Contained, Allowed: host.NewAllowedImages(),
		DataFolder: commonFolder(sources), InstallationName: host.InstallationName(installation)}
}

// makeRecordedFolders makes each folder the recorded containers bind, as the recorded helper containers made them on
// the daemon's machine: the host listens in some of them, such as a session's bridge folder, before its driver starts.
func makeRecordedFolders(t *testing.T, scenario recorded.Scenario) {
	t.Helper()
	for _, manifest := range recordedManifests(t, scenario) {
		for _, mount := range manifest.Mounts {
			if mount.Type == host.MountDaemonBind {
				if err := os.MkdirAll(mount.Source, 0o755); err != nil {
					t.Fatal(err)
				}
			}
		}
	}
}

// recordedManifests are the containers the scenario's recorded plans open, with the containers that prepare them.
func recordedManifests(t *testing.T, scenario recorded.Scenario) []host.ContainerManifest {
	t.Helper()
	calls, err := scenario.Calls(recording.WireHost)
	if err != nil {
		t.Fatal(err)
	}
	manifests := []host.ContainerManifest{}
	for _, call := range calls {
		body, _ := base64.StdEncoding.DecodeString(call.Answered.Body)
		instructions, _ := hostapitest.ClaimedOf(call, body)
		for _, instruction := range instructions {
			var plan hostapi.OpenPlan
			if instruction.Type != "open_container" || json.Unmarshal([]byte(instruction.Payload), &plan) != nil || plan.Container == nil {
				continue
			}
			manifests = append(manifests, *plan.Container)
			for _, preparation := range plan.Container.Preparations {
				manifests = append(manifests, preparation.Manifest)
			}
		}
	}
	return manifests
}

// commonFolder is the deepest folder every path lies in.
func commonFolder(paths []string) string {
	if len(paths) == 0 {
		return ""
	}
	common := strings.Split(paths[0], "/")
	for _, other := range paths[1:] {
		parts := strings.Split(other, "/")
		length := 0
		for length < len(common) && length < len(parts) && common[length] == parts[length] {
			length++
		}
		common = common[:length]
	}
	return strings.Join(common, "/")
}

func recordedStartupImages(t *testing.T, scenario recorded.Scenario) host.PinnedImages {
	t.Helper()
	calls, err := scenario.Calls(recording.WireDocker)
	if err != nil {
		t.Fatal(err)
	}
	var images host.PinnedImages
	for _, call := range calls {
		_, reference, inspect := strings.Cut(call.Asked.Path, "/images/")
		if call.Asked.Method == http.MethodGet && inspect && strings.HasSuffix(reference, "/json") {
			images = append(images, strings.TrimSuffix(reference, "/json"))
			continue
		}
		if len(images) > 0 {
			break
		}
	}
	if len(images) == 0 {
		t.Fatal("the recorded host startup contains no pinned-image inspections")
	}
	return images
}

// TestARecordedTerminalTurnPlaysThroughTheHostWhole runs the host against both wires of a recorded terminal turn,
// from startup through the last recorded cleanup request.
func TestARecordedTerminalTurnPlaysThroughTheHostWhole(t *testing.T) {
	playThroughTheHostWhole(t, recorded.MustLoad(t, "terminal-turn"))
}

// TestEachRecordedOutputHandoverPlaysThroughTheHostWhole plays each driver's recorded build that went on under its
// output number past its wait, and was read by that number, through the host from startup to its last call.
func TestEachRecordedOutputHandoverPlaysThroughTheHostWhole(t *testing.T) {
	for _, name := range []string{"claude-code-container-output-handover", "codex-container-output-handover"} {
		t.Run(name, func(t *testing.T) {
			playThroughTheHostWhole(t, recorded.MustLoad(t, name))
		})
	}
}

// TestEachRecordedOutputStopPlaysThroughTheHostWhole plays each driver's build that went on under its output number
// and was stopped from its page, lost its executor or saw its driver interrupted, through the host from startup to its
// last call.
func TestEachRecordedOutputStopPlaysThroughTheHostWhole(t *testing.T) {
	for _, name := range []string{
		"claude-code-numbered-output-stop",
		"codex-numbered-output-stop",
		"claude-code-numbered-output-executor-lost",
		"codex-numbered-output-executor-lost",
		"claude-code-numbered-output-interrupt",
		"codex-numbered-output-interrupt",
	} {
		t.Run(name, func(t *testing.T) {
			playThroughTheHostWhole(t, recorded.MustLoad(t, name))
		})
	}
}

// playThroughTheHostWhole runs the host against both wires of the recording until every recorded call was asked.
func playThroughTheHostWhole(t *testing.T, scenario recorded.Scenario) {
	t.Helper()
	makeRecordedFolders(t, scenario)
	journalWire := hostapitest.Replay(t, scenario)
	docker := dockermock.Play(t, scenario)
	if err := verifyArrangement(host.Contained, recordedStartupImages(t, scenario), docker.Host(), ""); err != nil {
		t.Fatal(err)
	}
	containers, err := host.ContainersOn(docker.Host(), recordedRules(t, scenario))
	if err != nil {
		t.Fatal(err)
	}
	enrollment := client.Enrollment{JournalURL: journalWire.URL, HostID: "host", Secret: hostapitest.EnrollmentSecret}
	journal := client.New(enrollment).WithArrangement(string(host.Contained))
	ctx, stop := context.WithTimeout(t.Context(), replayDeadline)
	defer stop()

	if _, err := startHostProtocol(ctx, journal, enrollment, t.TempDir(), map[string]string{}, containers,
		"development", hostProtocolOptions{}); err != nil {
		t.Fatal(err)
	}

	for !journalWire.Calls.IsPlayedWhole() {
		select {
		case <-ctx.Done():
			journalWire.Calls.AssertPlayedWhole(t)
			docker.AssertPlayedWhole(t)
			return
		case <-time.After(100 * time.Millisecond):
		}
	}
}
