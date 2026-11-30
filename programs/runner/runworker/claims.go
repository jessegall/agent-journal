package runworker

import (
	"bufio"
	"context"
	"encoding/json"
	"errors"
	"net"
	"time"

	"journal-runner/localsocket"
)

// ErrNotAdmitted is returned when the bridge holds no reservation for the command: the journal never admitted it.
var ErrNotAdmitted = errors.New("the journal did not admit this command")

// ClaimRequest is what the bridge's shell asks: the exact command the driver gave it, where and in which dialect.
type ClaimRequest struct {
	Command string `json:"command"`
	Cwd     string `json:"cwd"`
	Dialect string `json:"dialect"`
}

// ClaimReply hands the admission to run, or says none was reserved.
type ClaimReply struct {
	AdmissionID string `json:"admission_id,omitempty"`
}

// ServeClaims answers the bridge's shells until the listener closes.
func ServeClaims(listener net.Listener, reservations *Reservations) {
	for {
		connection, err := listener.Accept()
		if err != nil {
			return
		}
		go answerClaim(connection, reservations)
	}
}

func answerClaim(connection net.Conn, reservations *Reservations) {
	defer connection.Close()
	var request ClaimRequest
	if err := json.NewDecoder(bufio.NewReader(connection)).Decode(&request); err != nil {
		return
	}
	admission, _ := reservations.Claim(request.Command, request.Cwd, request.Dialect)
	_ = json.NewEncoder(connection).Encode(ClaimReply{AdmissionID: admission})
}

// ClaimAdmission asks the bridge at the socket for the admission reserved for the command.
func ClaimAdmission(socket string, request ClaimRequest) (string, error) {
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	connection, err := localsocket.Dial(ctx, net.Dialer{}, socket)
	if err != nil {
		return "", err
	}
	defer connection.Close()
	if err := json.NewEncoder(connection).Encode(request); err != nil {
		return "", err
	}
	var reply ClaimReply
	if err := json.NewDecoder(connection).Decode(&reply); err != nil {
		return "", err
	}
	if reply.AdmissionID == "" {
		return "", ErrNotAdmitted
	}
	return reply.AdmissionID, nil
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
