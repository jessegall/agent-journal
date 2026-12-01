package main

import (
	"context"
	"errors"
	"log"
	"os"
	"path/filepath"
	"strconv"
	"strings"

	"journal-runner/client"
	"journal-runner/host"
)

// ContainerRuntimeCapability is the capability a relay reports once its probe of the daemon passed, so the journal
// admits contained starts on the folder.
const ContainerRuntimeCapability = "container-runtime"

// errNoDaemonID refuses a daemon that names no id of its own: a grant could not be tied to it.
var errNoDaemonID = errors.New("the Docker daemon names no id")

// relayDocker is what a binding's relay offers of this machine's Docker: the containers it may run, held to the
// linked folder and the relay's own state, and the report of its probe; nothing for an owner who kept the folder to
// its terminal or a daemon whose probe failed.
type relayDocker struct {
	containers host.Containers
	report     *client.DockerReport
}

// docker probes this machine's Docker daemon for the binding when the owner allowed it, and offers the containers
// only once the probe passed.
func (binder bindingRelay) docker(ctx context.Context, relayFolder string) relayDocker {
	if !binder.binding.RunsContainers {
		return relayDocker{}
	}
	rules := host.ContainerRules{Arrangement: host.Local, BindRoots: []string{binder.binding.CanonicalRoot, relayFolder}}
	containers, err := host.ContainersOn("", rules)
	if err != nil {
		log.Printf("Docker is not offered for this folder: %v", err)
		return relayDocker{}
	}
	report, err := probeDocker(ctx, containers, relayFolder)
	if err != nil {
		log.Printf("Docker is not offered for this folder: %v", err)
		return relayDocker{}
	}
	return relayDocker{containers: containers, report: &report}
}

// probeDocker checks the daemon holds container budgets and names itself, and answers what it proved, under a new
// generation of the relay's probe.
func probeDocker(ctx context.Context, containers host.Containers, relayFolder string) (client.DockerReport, error) {
	if err := containers.AssertBudgetsEnforced(ctx); err != nil {
		return client.DockerReport{}, err
	}
	daemonID, err := containers.DaemonID(ctx)
	if err != nil {
		return client.DockerReport{}, err
	}
	if daemonID == "" {
		return client.DockerReport{}, errNoDaemonID
	}
	capabilities := []string{ContainerRuntimeCapability}
	if containers.SupportsVolumeSubpaths(ctx) {
		capabilities = append(capabilities, host.VolumeSubpathCapability)
	}
	generation, err := nextProbeGeneration(relayFolder)
	if err != nil {
		return client.DockerReport{}, err
	}
	return client.DockerReport{DaemonID: daemonID, BootGeneration: generation, Capabilities: capabilities}, nil
}

// nextProbeGeneration raises and keeps the relay's generation of its Docker probe, so a grant made before this probe
// no longer matches.
func nextProbeGeneration(relayFolder string) (int, error) {
	// The probe runs before the relay serves its first instruction, so its folder may not exist yet.
	if err := os.MkdirAll(relayFolder, 0o700); err != nil {
		return 0, err
	}
	file := filepath.Join(relayFolder, "docker-generation")
	held, _ := os.ReadFile(file)
	generation, _ := strconv.Atoi(strings.TrimSpace(string(held)))
	generation++
	return generation, os.WriteFile(file, []byte(strconv.Itoa(generation)+"\n"), 0o600)
}
