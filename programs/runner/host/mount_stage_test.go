package host

import (
	"context"
	"testing"

	"journal-runner/dockermock"
)

// recordingStage pins each source onto a mount point named after it and remembers what it pinned and released.
type recordingStage struct {
	pinned   map[string][]string
	released []string
}

func (stage *recordingStage) Pin(container string, sources []string) (map[string]string, error) {
	points := map[string]string{}
	for _, source := range sources {
		points[source] = "/srv/stage/" + container + source
		stage.pinned[container] = append(stage.pinned[container], source)
	}
	return points, nil
}

func (stage *recordingStage) Release(container string) error {
	stage.released = append(stage.released, container)
	return nil
}

// The daemon gets each bind mount's pinned mount point, never the path itself, and removing the container releases
// them; a create the daemon refuses releases them too.
func TestTheDaemonGetsPinnedMountPointsAndRemovalReleasesThem(t *testing.T) {
	daemon := dockermock.Start(t, recordedImage)
	containers, err := containersRecordedInto(daemon.Host(), ContainerRules{Arrangement: Local}, recordedRun(t, false))
	if err != nil {
		t.Fatal(err)
	}
	stage := &recordingStage{pinned: map[string][]string{}}
	containers.Stage = stage
	ctx := context.Background()
	manifest := ContainerManifest{Name: "writer", Image: recordedImage, Restart: "no",
		Mounts: []ContainerMount{{Type: MountBind, Source: "/home/owner/shop/.journal/worktrees/e/a", Target: "/workspace", IsWritable: true}}}

	if _, err := containers.Create(ctx, manifest, ContainerProcess{Command: []string{"work"}}); err != nil {
		t.Fatal(err)
	}
	created, _ := daemon.Container("writer")
	if source := created.HostConfig.Mounts[0].Source; source != "/srv/stage/writer/home/owner/shop/.journal/worktrees/e/a" {
		t.Fatalf("the daemon was handed %s, not the pinned mount point", source)
	}
	if err := containers.Remove(ctx, "writer", 1); err != nil {
		t.Fatal(err)
	}

	daemon.Refuse("POST", "/containers/create", 500, "no room", 1)
	manifest.Name = "refused"
	if _, err := containers.Create(ctx, manifest, ContainerProcess{Command: []string{"work"}}); err == nil {
		t.Fatal("the refused create succeeded")
	}
	if len(stage.released) != 2 || stage.released[0] != "writer" || stage.released[1] != "refused" {
		t.Fatalf("the stage released %v", stage.released)
	}
}
