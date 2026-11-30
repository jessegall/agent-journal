package runworker

import (
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"sync"

	"journal-runner/client"
)

// ErrReservationTaken is returned when another native call already holds an unclaimed reservation for the same
// command, folder and dialect: the bridge could not tell the two apart.
var ErrReservationTaken = errors.New("another call already waits to run this command in this folder")

// Reservations holds what the shell bridge may run in one session: each admitted shell call, keyed by the exact
// command, folder and dialect the driver runs, claimed once by the bridge's shell.
type Reservations struct {
	mutex   sync.Mutex
	waiting map[string]client.BridgeReservation
}

// NewReservations holds none yet.
func NewReservations() *Reservations {
	return &Reservations{waiting: map[string]client.BridgeReservation{}}
}

// Reserve keeps the admission for its command; the same native call reserving again changes nothing, another call
// for the same command, folder and dialect is refused until the first is claimed.
func (reservations *Reservations) Reserve(reservation client.BridgeReservation) error {
	reservations.mutex.Lock()
	defer reservations.mutex.Unlock()
	key := tupleOf(reservation.Command, reservation.Cwd, reservation.Dialect)
	if held, isHeld := reservations.waiting[key]; isHeld && held.CallID != reservation.CallID {
		return ErrReservationTaken
	}
	reservations.waiting[key] = reservation
	return nil
}

// Claim hands the admission reserved for this command, folder and dialect, once; a command nothing reserved, or one
// already claimed, gets none.
func (reservations *Reservations) Claim(command string, cwd string, dialect string) (string, bool) {
	reservations.mutex.Lock()
	defer reservations.mutex.Unlock()
	key := tupleOf(command, cwd, dialect)
	held, isHeld := reservations.waiting[key]
	if !isHeld {
		return "", false
	}
	delete(reservations.waiting, key)
	return held.AdmissionID, true
}

func tupleOf(command string, cwd string, dialect string) string {
	digest := sha256.Sum256([]byte(command))
	return dialect + "\x00" + cwd + "\x00" + hex.EncodeToString(digest[:])
}
