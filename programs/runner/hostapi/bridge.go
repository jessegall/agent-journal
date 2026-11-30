package hostapi

import (
	"bytes"
	"errors"
	"os"
	"os/exec"
	"path/filepath"
	"strings"

	"journal-runner/host"
	"journal-runner/localsocket"
	"journal-runner/runworker"
)

// sessionLabel is the container label that names a contained start's session (App\Hosts\ContainerLabels::SESSION).
const sessionLabel = "journal.session"

// supervisorEntry is the journal's own console in the runner image, whose process:run supervises an admitted run.
var supervisorEntry = []string{"php", "/app/artisan", "process:run", "--admission"}

// listenBridge serves a contained session's shell bridge in the session's folder, which its container binds at
// /run/journal-bridge: the session's hooks reserve what the journal admitted, and its shell has the claimed admission
// run here under the journal's supervisor, its parts reaching the container through the session's executor. Timed runs
// are owned by the session's custodian, so they outlive the tool call. A start with no session folder serves none.
func (table *ProcessTable) listenBridge(held *heldProcess) (func(), error) {
	session := sessionOf(held.plan.Container)
	if session == "" || table.sessionsFolder == "" {
		return func() {}, nil
	}
	sessionFolder := filepath.Join(table.sessionsFolder, session)
	// A socket a crashed host left behind is replaced: this host owns the session's bridge from here.
	bridgeSocket := filepath.Join(sessionFolder, "bridge", "bridge.sock")
	_ = os.Remove(bridgeSocket)
	bridge, err := localsocket.Listen(bridgeSocket)
	if err != nil {
		return func() {}, err
	}
	custodianSocket := filepath.Join(table.stateFolder, "processes", held.id, "custodian.sock")
	if err := os.MkdirAll(filepath.Dir(custodianSocket), 0o700); err != nil {
		_ = bridge.Close()
		return func() {}, err
	}
	_ = os.Remove(custodianSocket)
	custodian, err := localsocket.Listen(custodianSocket)
	if err != nil {
		_ = bridge.Close()
		return func() {}, err
	}
	closeBoth := func() {
		_ = bridge.Close()
		_ = custodian.Close()
	}
	go func() { _ = runworker.New().Serve(custodian) }()
	go runworker.ServeBridge(bridge, runworker.NewReservations(), supervise(
		filepath.Join(sessionFolder, "executor", "exec.sock"),
		custodianSocket,
		table.journalURL,
	))
	go func() {
		<-held.exited
		closeBoth()
	}()
	return closeBoth, nil
}

// grantVariables are the start's own credentials the shell hands over; nothing else it sends reaches the supervisor.
var grantVariables = []string{"JOURNAL_START_TOKEN=", "JOURNAL_PROFILE=", "JOURNAL_PROFILE_REVISION="}

// supervise runs a claimed admission with the journal's console, with the start's grant the shell handed over and the
// session's executor and custodian, reaching the journal where this host does, and sends its output to the shell as
// it comes.
func supervise(executorSocket string, custodianSocket string, journalURL string) runworker.AdmittedRunner {
	return func(admissionID string, grant []string, _ string, send func(runworker.BridgeReply)) int {
		command := exec.Command(supervisorEntry[0], append(supervisorEntry[1:], admissionID)...)
		command.Dir = "/app"
		command.Env = append(grantOf(grant),
			"PATH=/usr/local/bin:/usr/bin:/bin",
			"HOME=/tmp",
			"JOURNAL_URL="+journalURL,
			"JOURNAL_EXECUTOR_SOCKET="+executorSocket,
			"JOURNAL_EXECUTOR_RELAY="+relayProgram(),
			"JOURNAL_RUN_CUSTODIAN="+custodianSocket,
		)
		command.Stdout = replyWriter{send: send, isError: false}
		command.Stderr = replyWriter{send: send, isError: true}
		err := command.Run()
		var exited *exec.ExitError
		if errors.As(err, &exited) {
			return exited.ExitCode()
		}
		if err != nil {
			send(runworker.BridgeReply{Stderr: []byte("journal-runner: the supervisor could not start: " + err.Error() + "\n")})
			return 126
		}
		return 0
	}
}

// replyWriter sends each piece of the supervisor's output to the shell as it is written.
type replyWriter struct {
	send    func(runworker.BridgeReply)
	isError bool
}

func (writer replyWriter) Write(piece []byte) (int, error) {
	copied := bytes.Clone(piece)
	if writer.isError {
		writer.send(runworker.BridgeReply{Stderr: copied})
	} else {
		writer.send(runworker.BridgeReply{Stdout: copied})
	}
	return len(piece), nil
}

// relayProgram is this runner itself, whose exec-part relays each part of a supervised run to the executor.
func relayProgram() string {
	self, err := os.Executable()
	if err != nil {
		return "journal-runner"
	}
	return self
}

// grantOf keeps the grant's own credentials of what the shell sent.
func grantOf(sent []string) []string {
	kept := []string{}
	for _, variable := range sent {
		for _, prefix := range grantVariables {
			if strings.HasPrefix(variable, prefix) {
				kept = append(kept, variable)
			}
		}
	}
	return kept
}

func sessionOf(container *host.ContainerManifest) string {
	if container == nil {
		return ""
	}
	for _, label := range container.Labels {
		if label.Name == sessionLabel && isPlainName(label.Value) {
			return label.Value
		}
	}
	return ""
}

// selectorUser alone may repoint a session container's /workspace.
const selectorUser = "10005:10005"

// isProjectFolder is whether the folder is one project folder under /projects, scratch included.
func isProjectFolder(folder string) bool {
	return filepath.Dir(folder) == "/projects" && filepath.Clean(folder) == folder && isPlainName(filepath.Base(folder))
}
