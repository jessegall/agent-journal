package runworker

import (
	"bufio"
	"context"
	"encoding/json"
	"errors"
	"io"
	"journal-runner/client"
	"net"
	"time"

	"journal-runner/localsocket"
)

// ErrNotAdmitted is returned when the bridge holds no reservation for the command: the journal never admitted it.
var ErrNotAdmitted = errors.New("the journal did not admit this command")

// BridgeRequest is one call on a session's shell bridge: a hook reserving what the journal admitted, or the shell
// claiming the admission for the exact command the driver gave it, where and in which dialect. In a container the
// shell asks the bridge to run the claimed admission itself and hands it the start's grant to run it with.
type BridgeRequest struct {
	Operation   string                    `json:"operation"`
	Reservation *client.BridgeReservation `json:"reservation,omitempty"`
	Command     string                    `json:"command,omitempty"`
	Cwd         string                    `json:"cwd,omitempty"`
	Dialect     string                    `json:"dialect,omitempty"`
	Grant       []string                  `json:"grant,omitempty"`
}

// BridgeReply acknowledges a reservation, hands a claimed admission, carries a piece of a run's output or its exit,
// or refuses.
type BridgeReply struct {
	AdmissionID string `json:"admission_id,omitempty"`
	Stdout      []byte `json:"stdout,omitempty"`
	Stderr      []byte `json:"stderr,omitempty"`
	Exit        *int   `json:"exit,omitempty"`
	Refusal     string `json:"refusal,omitempty"`
}

// AdmittedRunner runs a claimed admission for the shell that claimed it, sending its output and then its exit.
type AdmittedRunner func(admissionID string, grant []string, cwd string, send func(BridgeReply)) int

// ServeBridge answers the session's hooks and shell until the listener closes; with no runner the shell only claims.
func ServeBridge(listener net.Listener, reservations *Reservations, run AdmittedRunner) {
	for {
		connection, err := listener.Accept()
		if err != nil {
			return
		}
		go answerBridge(connection, reservations, run)
	}
}

// ServeClaims answers a host session's hooks and shell, which runs what it claims itself.
func ServeClaims(listener net.Listener, reservations *Reservations) {
	ServeBridge(listener, reservations, nil)
}

func answerBridge(connection net.Conn, reservations *Reservations, run AdmittedRunner) {
	defer connection.Close()
	var request BridgeRequest
	if err := json.NewDecoder(bufio.NewReader(connection)).Decode(&request); err != nil {
		return
	}
	encoder := json.NewEncoder(connection)
	send := func(reply BridgeReply) { _ = encoder.Encode(reply) }
	switch request.Operation {
	case "reserve":
		if request.Reservation == nil {
			send(BridgeReply{Refusal: "no reservation"})
			return
		}
		if err := reservations.Reserve(*request.Reservation); err != nil {
			send(BridgeReply{Refusal: err.Error()})
			return
		}
		send(BridgeReply{})
	case "run":
		admission, isReserved := reservations.Claim(request.Command, request.Cwd, request.Dialect)
		if !isReserved || run == nil {
			send(BridgeReply{Refusal: ErrNotAdmitted.Error()})
			return
		}
		exit := run(admission, request.Grant, request.Cwd, send)
		send(BridgeReply{Exit: &exit})
	default:
		admission, _ := reservations.Claim(request.Command, request.Cwd, request.Dialect)
		send(BridgeReply{AdmissionID: admission})
	}
}

// ClaimRequest is what a host session's shell claims: the exact command, its folder and its dialect.
type ClaimRequest struct {
	Command string
	Cwd     string
	Dialect string
}

// ClaimAdmission asks the bridge at the socket for the admission reserved for the command.
func ClaimAdmission(socket string, request ClaimRequest) (string, error) {
	reply, err := askBridge(socket, BridgeRequest{
		Operation: "claim", Command: request.Command, Cwd: request.Cwd, Dialect: request.Dialect,
	})
	if err != nil {
		return "", err
	}
	if reply.AdmissionID == "" {
		return "", ErrNotAdmitted
	}
	return reply.AdmissionID, nil
}

// ReserveAdmission registers what the journal admitted with the session's bridge before the hook answers the driver.
func ReserveAdmission(socket string, reservation client.BridgeReservation) error {
	reply, err := askBridge(socket, BridgeRequest{Operation: "reserve", Reservation: &reservation})
	if err != nil {
		return err
	}
	if reply.Refusal != "" {
		return errors.New(reply.Refusal)
	}
	return nil
}

// RunAdmitted asks a container session's bridge to run the admission reserved for the command, writing its output as
// it comes and answering its exit code.
func RunAdmitted(socket string, request BridgeRequest, stdout, stderr io.Writer) (int, error) {
	request.Operation = "run"
	connection, err := dialBridge(socket)
	if err != nil {
		return 0, err
	}
	defer connection.Close()
	if err := json.NewEncoder(connection).Encode(request); err != nil {
		return 0, err
	}
	decoder := json.NewDecoder(connection)
	for {
		var reply BridgeReply
		if err := decoder.Decode(&reply); err != nil {
			return 0, err
		}
		if reply.Refusal != "" {
			return 0, errors.New(reply.Refusal)
		}
		_, _ = stdout.Write(reply.Stdout)
		_, _ = stderr.Write(reply.Stderr)
		if reply.Exit != nil {
			return *reply.Exit, nil
		}
	}
}

func askBridge(socket string, request BridgeRequest) (BridgeReply, error) {
	connection, err := dialBridge(socket)
	if err != nil {
		return BridgeReply{}, err
	}
	defer connection.Close()
	if err := json.NewEncoder(connection).Encode(request); err != nil {
		return BridgeReply{}, err
	}
	var reply BridgeReply
	if err := json.NewDecoder(connection).Decode(&reply); err != nil {
		return BridgeReply{}, err
	}
	return reply, nil
}

func dialBridge(socket string) (net.Conn, error) {
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	return localsocket.Dial(ctx, net.Dialer{}, socket)
}

// ErrIncompatible is returned when the custodian at a socket speaks another protocol than this caller.
var ErrIncompatible = errors.New("the run custodian speaks another protocol")

// CheckCapability asks the custodian at the socket which protocol it speaks and refuses any but this one's.
func CheckCapability(socket string) error {
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	connection, err := localsocket.Dial(ctx, net.Dialer{}, socket)
	if err != nil {
		return err
	}
	defer connection.Close()
	if err := json.NewEncoder(connection).Encode(Request{Operation: "capability"}); err != nil {
		return err
	}
	var reply Reply
	if err := json.NewDecoder(connection).Decode(&reply); err != nil {
		return err
	}
	if reply.State != Capability {
		return ErrIncompatible
	}
	return nil
}
