package runworker

import (
	"errors"
	"path/filepath"
	"testing"

	"journal-runner/client"
	"journal-runner/localsocket"
)

func TestAReservedCommandIsClaimedOnceAndAnotherCallForItWaits(t *testing.T) {
	reservations := NewReservations()
	first := client.BridgeReservation{AdmissionID: "admission-1", Command: "ls", Cwd: "/work", Dialect: "bash", CallID: "call-1"}
	other := first
	other.CallID = "call-2"

	if err := reservations.Reserve(first); err != nil {
		t.Fatal(err)
	}
	if err := reservations.Reserve(first); err != nil {
		t.Fatalf("the same call reserving again was refused: %v", err)
	}
	if err := reservations.Reserve(other); !errors.Is(err, ErrReservationTaken) {
		t.Fatalf("another call for the same command got %v, want ErrReservationTaken", err)
	}
	if admission, ok := reservations.Claim("ls", "/work", "bash"); !ok || admission != "admission-1" {
		t.Fatalf("claim answered %q %v", admission, ok)
	}
	if _, ok := reservations.Claim("ls", "/work", "bash"); ok {
		t.Fatal("a reservation was claimed twice")
	}
}

func TestTheBridgeHandsOnlyAReservedCommandsAdmission(t *testing.T) {
	reservations := NewReservations()
	_ = reservations.Reserve(client.BridgeReservation{AdmissionID: "admission-1", Command: "ls", Cwd: "/work", Dialect: "bash", CallID: "call-1"})
	socket := filepath.Join(t.TempDir(), "bridge.sock")
	listener, err := localsocket.Listen(socket)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	go ServeClaims(listener, reservations)

	admission, err := ClaimAdmission(socket, ClaimRequest{Command: "ls", Cwd: "/work", Dialect: "bash"})
	if err != nil || admission != "admission-1" {
		t.Fatalf("claim answered %q %v", admission, err)
	}
	if _, err := ClaimAdmission(socket, ClaimRequest{Command: "rm -rf /", Cwd: "/work", Dialect: "bash"}); !errors.Is(err, ErrNotAdmitted) {
		t.Fatalf("an unreserved command got %v, want ErrNotAdmitted", err)
	}
}

func TestACustodianAnswersItsCapabilityAndAnotherIsRefused(t *testing.T) {
	socket := filepath.Join(t.TempDir(), "custodian.sock")
	listener, err := localsocket.Listen(socket)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = listener.Close() })
	go func() { _ = New().Serve(listener) }()

	if err := CheckCapability(socket); err != nil {
		t.Fatalf("the custodian's own capability was refused: %v", err)
	}

	other := filepath.Join(t.TempDir(), "other.sock")
	otherListener, err := localsocket.Listen(other)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = otherListener.Close() })
	go ServeClaims(otherListener, NewReservations())
	if err := CheckCapability(other); !errors.Is(err, ErrIncompatible) {
		t.Fatalf("a socket speaking another protocol got %v, want ErrIncompatible", err)
	}
}
