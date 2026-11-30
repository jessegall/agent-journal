package runworker

import (
	"context"
	"encoding/json"
	"net"
	"os"
	"path/filepath"
	"strings"
	"testing"

	"journal-runner/localsocket"
)

func TestASilentRunGoesOnAfterItsObserverDisconnects(t *testing.T) {
	socket := startWorker(t)
	marker := filepath.Join(t.TempDir(), "ran")
	command := []string{"sh", "-c", "sleep 0.3; echo once >> " + marker + "; echo done"}

	first := send(t, socket, Request{Operation: "submit", RunID: "run-1", Command: command})
	again := send(t, socket, Request{Operation: "submit", RunID: "run-1", Command: command})
	ended := send(t, socket, Request{Operation: "attach", RunID: "run-1"})

	if first.State != "owned" || again.Refusal != "" {
		t.Fatalf("submit answered %+v then %+v", first, again)
	}
	if ended.Exit == nil || *ended.Exit != 0 || strings.TrimSpace(ended.Output) != "done" {
		t.Fatalf("attach answered %+v", ended)
	}
	ran, err := os.ReadFile(marker)
	if err != nil || strings.Count(string(ran), "once") != 1 {
		t.Fatalf("the run ran %q times, want once (%v)", ran, err)
	}
}

func TestAHandoverStaysSwitchedOff(t *testing.T) {
	socket := startWorker(t)

	reply := send(t, socket, Request{Operation: "handover", RunID: "run-1"})

	if reply.Refusal == "" {
		t.Fatalf("handover answered %+v, want a refusal", reply)
	}
}

func startWorker(t *testing.T) string {
	t.Helper()
	socket := filepath.Join(t.TempDir(), "worker.sock")
	listener, err := localsocket.Listen(socket)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	go func() { _ = New().Serve(listener) }()
	return socket
}

// send writes one request and reads one reply, then disconnects, as an observer that goes away does.
func send(t *testing.T, socket string, request Request) Reply {
	t.Helper()
	connection, err := localsocket.Dial(context.Background(), net.Dialer{}, socket)
	if err != nil {
		t.Fatal(err)
	}
	defer connection.Close()
	if err := json.NewEncoder(connection).Encode(request); err != nil {
		t.Fatal(err)
	}
	var reply Reply
	if err := json.NewDecoder(connection).Decode(&reply); err != nil {
		t.Fatal(err)
	}
	return reply
}
