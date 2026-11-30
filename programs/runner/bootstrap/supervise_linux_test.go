//go:build linux

package bootstrap

import (
	"os"
	"os/exec"
	"syscall"
	"testing"
)

// TestTheRelayPassesEachSignalTheInitWritesToTheProgram writes an interrupt to the control pipe: the program alone
// ends on it, as the host's interrupt of a container reaches only its driver.
func TestTheRelayPassesEachSignalTheInitWritesToTheProgram(t *testing.T) {
	reading, writing, err := os.Pipe()
	if err != nil {
		t.Fatal(err)
	}
	program := exec.Command("sleep", "60")
	if err := program.Start(); err != nil {
		t.Fatal(err)
	}
	go relayControl(reading, program.Process)

	if _, err := writing.Write([]byte{byte(syscall.SIGINT)}); err != nil {
		t.Fatal(err)
	}
	_ = program.Wait()

	status := program.ProcessState.Sys().(syscall.WaitStatus)
	if !status.Signaled() || status.Signal() != syscall.SIGINT {
		t.Fatalf("the program ended %v, want ended by the interrupt", program.ProcessState)
	}
}
