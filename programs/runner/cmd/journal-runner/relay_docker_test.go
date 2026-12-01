package main

import (
	"context"
	"path/filepath"
	"slices"
	"testing"

	"journal-runner/dockermock"
	"journal-runner/host"
)

// A daemon that holds budgets and names itself passes the probe: the report names it, what it proved, and a probe
// generation that rises with each probe.
func TestADaemonThatHoldsBudgetsPassesTheProbeUnderARisingGeneration(t *testing.T) {
	daemon := dockermock.Start(t)
	containers, err := host.ContainersOn(daemon.Host(), host.ContainerRules{Arrangement: host.Local})
	if err != nil {
		t.Fatal(err)
	}
	folder := t.TempDir()
	ctx := context.Background()

	first, err := probeDocker(ctx, containers, folder)
	if err != nil {
		t.Fatal(err)
	}
	second, err := probeDocker(ctx, containers, folder)
	if err != nil {
		t.Fatal(err)
	}

	if first.DaemonID == "" || first.BootGeneration != 1 || second.BootGeneration != 2 ||
		!slices.Equal(first.Capabilities, []string{ContainerRuntimeCapability, host.VolumeSubpathCapability}) {
		t.Fatalf("the probe reported %+v then %+v", first, second)
	}
}

// A daemon that cannot hold budgets fails the probe, so the relay offers no containers and reports no Docker.
func TestAFailingProbeKeepsContainedStartsOff(t *testing.T) {
	daemon := dockermock.Start(t)
	daemon.CgroupDriver = "none"
	containers, err := host.ContainersOn(daemon.Host(), host.ContainerRules{Arrangement: host.Local})
	if err != nil {
		t.Fatal(err)
	}

	if _, err := probeDocker(context.Background(), containers, t.TempDir()); err == nil {
		t.Fatal("a daemon without budgets passed the probe")
	}
}

func TestTheFirstProbeOfANewRelayFolderMakesTheFolderAndStartsAtOne(t *testing.T) {
	relayFolder := filepath.Join(t.TempDir(), "relays", "binding-1")

	generation, err := nextProbeGeneration(relayFolder)

	if err != nil || generation != 1 {
		t.Fatalf("the first probe of a new relay folder answered %d, %v; want 1 and no error", generation, err)
	}
}
