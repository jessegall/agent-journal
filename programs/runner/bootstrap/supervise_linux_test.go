//go:build linux

package bootstrap

import (
	"os"
	"os/exec"
	"path/filepath"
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

// TestTheProgramReadsEachReadFileOnTheDescriptorAfterItsStreams opens a token file as the init does and starts the
// program through the relay: the program reads it on descriptor 3, and only the files before the program are read.
func TestTheProgramReadsEachReadFileOnTheDescriptorAfterItsStreams(t *testing.T) {
	token := filepath.Join(t.TempDir(), "provider-token")
	if err := os.WriteFile(token, []byte("sk-test-token"), 0o600); err != nil {
		t.Fatal(err)
	}
	reads, err := openReadFiles([]string{token})
	if err != nil {
		t.Fatal(err)
	}
	control, writing, err := os.Pipe()
	if err != nil {
		t.Fatal(err)
	}
	defer writing.Close()
	output := filepath.Join(t.TempDir(), "read")
	shell, err := exec.LookPath("sh")
	if err != nil {
		t.Fatal(err)
	}

	code, err := runRelayed(shell, []string{"sh", "-c", "cat <&3 > " + output}, os.Environ(), control, reads)
	if err != nil || code != 0 {
		t.Fatalf("the program ended %d, %v", code, err)
	}

	read, err := os.ReadFile(output)
	if err != nil || string(read) != "sk-test-token" {
		t.Fatalf("the program read %q, %v; want the token", read, err)
	}
	paths, program := readPathsOf(programRole, []string{readFilePrefix + token, "driver", readFilePrefix + "kept"})
	if len(paths) != 1 || paths[0] != token || len(program) != 2 || program[0] != "driver" {
		t.Fatalf("the relay read %v and runs %v; want the token's file and the driver with its own arguments", paths, program)
	}
	if _, missing := openReadFiles([]string{filepath.Join(t.TempDir(), "missing")}); missing == nil {
		t.Fatal("a missing read file was opened")
	}
}
