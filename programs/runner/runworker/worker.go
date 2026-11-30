// Package runworker is the run custodian: a local service that owns an admitted run's process from launch to its
// end, so the run goes on when the observer that started it disconnects. Callers attach to a run by its id and read
// its output; handing a run over to another owner stays switched off.
package runworker

import (
	"bufio"
	"encoding/json"
	"errors"
	"net"
	"os/exec"
	"sync"
	"syscall"
)

// Capability names the protocol this custodian speaks; a caller that speaks another refuses to hand it a run.
const Capability = "runworker/1"

// heldOutputLimit is the most output bytes a custody keeps for callers that attach later.
const heldOutputLimit = 1 << 20

// Request is one line a caller sends: submit a run, attach to it, or ask for a handover.
type Request struct {
	Operation   string   `json:"operation"`
	RunID       string   `json:"run_id"`
	Command     []string `json:"command,omitempty"`
	Folder      string   `json:"folder,omitempty"`
	Environment []string `json:"environment,omitempty"`
}

// Reply is one line the worker answers: the run's state, a piece of its output, its exit, or a refusal.
type Reply struct {
	RunID   string `json:"run_id"`
	State   string `json:"state,omitempty"`
	Output  string `json:"output,omitempty"`
	Exit    *int   `json:"exit,omitempty"`
	Refusal string `json:"refusal,omitempty"`
}

// Worker owns every run submitted to it.
type Worker struct {
	mutex sync.Mutex
	runs  map[string]*custody
}

// New is a worker that owns no run yet.
func New() *Worker {
	return &Worker{runs: map[string]*custody{}}
}

// Serve answers every caller of the listener until it closes.
func (worker *Worker) Serve(listener net.Listener) error {
	for {
		connection, err := listener.Accept()
		if errors.Is(err, net.ErrClosed) {
			return nil
		}
		if err != nil {
			return err
		}
		go worker.answer(connection)
	}
}

func (worker *Worker) answer(connection net.Conn) {
	defer connection.Close()
	var request Request
	if err := json.NewDecoder(bufio.NewReader(connection)).Decode(&request); err != nil {
		return
	}
	encoder := json.NewEncoder(connection)
	switch request.Operation {
	case "submit":
		_ = encoder.Encode(worker.submit(request))
	case "attach":
		worker.attach(request.RunID, encoder)
	case "capability":
		_ = encoder.Encode(Reply{State: Capability})
	case "handover":
		_ = encoder.Encode(Reply{RunID: request.RunID, Refusal: "handover is switched off"})
	default:
		_ = encoder.Encode(Reply{RunID: request.RunID, Refusal: "unknown operation"})
	}
}

// submit launches the run once; a run already owned answers its state and is never launched again.
func (worker *Worker) submit(request Request) Reply {
	worker.mutex.Lock()
	defer worker.mutex.Unlock()
	if owned, isOwned := worker.runs[request.RunID]; isOwned {
		return Reply{RunID: request.RunID, State: owned.state()}
	}
	if len(request.Command) == 0 {
		return Reply{RunID: request.RunID, Refusal: "no command to run"}
	}
	held, err := launch(request)
	if err != nil {
		return Reply{RunID: request.RunID, Refusal: err.Error()}
	}
	worker.runs[request.RunID] = held
	return Reply{RunID: request.RunID, State: held.state()}
}

// attach sends what the run printed, then its exit once it ends; a caller that goes away leaves the run running.
func (worker *Worker) attach(runID string, encoder *json.Encoder) {
	worker.mutex.Lock()
	held, isOwned := worker.runs[runID]
	worker.mutex.Unlock()
	if !isOwned {
		_ = encoder.Encode(Reply{RunID: runID, Refusal: "no run of this id is owned here"})
		return
	}
	<-held.done
	exit := held.exitCode
	_ = encoder.Encode(Reply{RunID: runID, Output: held.output.String(), Exit: &exit, State: "ended"})
}

func launch(request Request) (*custody, error) {
	command := exec.Command(request.Command[0], request.Command[1:]...)
	command.Dir = request.Folder
	command.Env = request.Environment
	// Its own process group, so the run outlives the caller and a stop reaches every descendant.
	command.SysProcAttr = &syscall.SysProcAttr{Setsid: true}
	held := &custody{done: make(chan struct{}), output: &boundedOutput{limit: heldOutputLimit}}
	command.Stdout = held.output
	command.Stderr = held.output
	if err := command.Start(); err != nil {
		return nil, err
	}
	go held.wait(command)
	return held, nil
}
