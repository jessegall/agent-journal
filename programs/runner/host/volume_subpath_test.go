package host

import (
	"context"
	"errors"
	"testing"

	"journal-runner/dockermock"
)

// subpathOf is a pointer to the subpath, as a mount record carries one.
func subpathOf(subpath string) *string {
	return &subpath
}

// containedSubpathRules are the rules of a contained host of the journal installation that allows the recorded image.
func containedSubpathRules() ContainerRules {
	allowed := NewAllowedImages()
	allowed.Replace([]string{recordedImage})
	return ContainerRules{Arrangement: Contained, InstallationName: "journal", Allowed: allowed, DataFolder: "/srv/data"}
}

// A volume mount with a subpath shows the container only that folder of the volume.
func TestAVolumeMountWithASubpathMountsThatFolderOfTheVolume(t *testing.T) {
	daemon := dockermock.Start(t, recordedImage)
	daemon.AddVolume("journal-project-1", map[string]string{})
	containers, err := containersRecordedInto(daemon.Host(), containedSubpathRules(), recordedRun(t, false))
	if err != nil {
		t.Fatal(err)
	}
	manifest := ContainerManifest{Name: "journal-worker", Image: recordedImage, Restart: "no", Network: "journal-net-w1",
		Mounts: []ContainerMount{{Type: MountVolume, Source: "journal-project-1", Target: "/workspace", IsWritable: true,
			Subpath: subpathOf("project")}}}

	if _, err := containers.Create(context.Background(), manifest, ContainerProcess{Command: []string{"work"}}); err != nil {
		t.Fatal(err)
	}

	created, _ := daemon.Container("journal-worker")
	mounts := created.HostConfig.Mounts
	if len(mounts) != 1 || mounts[0].Source != "journal-project-1" || mounts[0].VolumeOptions == nil ||
		mounts[0].VolumeOptions.Subpath != "project" || mounts[0].ReadOnly {
		t.Fatalf("the volume was mounted as %+v", mounts)
	}
}

// A subpath that leaves its volume, is absolute, or sits on a mount that is no volume is refused before the daemon
// is asked.
func TestASubpathOutsideItsVolumeOrOnAnotherMountIsRefused(t *testing.T) {
	daemon := dockermock.Start(t, recordedImage)
	containers, err := containersRecordedInto(daemon.Host(), containedSubpathRules(), recordedRun(t, false))
	if err != nil {
		t.Fatal(err)
	}
	refused := map[string]ContainerMount{
		"an absolute subpath": {Type: MountVolume, Source: "journal-project-1", Target: "/workspace",
			Subpath: subpathOf("/etc")},
		"a step up": {Type: MountVolume, Source: "journal-project-1", Target: "/workspace",
			Subpath: subpathOf("../journal-other")},
		"a step up inside": {Type: MountVolume, Source: "journal-project-1", Target: "/workspace",
			Subpath: subpathOf("project/../../other")},
		"an empty subpath": {Type: MountVolume, Source: "journal-project-1", Target: "/workspace",
			Subpath: subpathOf("")},
		"a subpath on a bind": {Type: MountDaemonBind, Source: "/srv/data/project", Target: "/workspace",
			Subpath: subpathOf("project")},
	}

	for name, mounted := range refused {
		manifest := ContainerManifest{Name: "journal-worker", Image: recordedImage, Restart: "no",
			Network: "journal-net-w1", Mounts: []ContainerMount{mounted}}
		if _, err := containers.Create(context.Background(), manifest, ContainerProcess{}); !errors.Is(err, ErrManifestUnsafe) {
			t.Errorf("%s was not refused as unsafe: %v", name, err)
		}
	}
	if len(daemon.Created()) != 0 {
		t.Fatalf("the daemon was asked to create %d containers", len(daemon.Created()))
	}
}

// The host reports that its daemon mounts a folder of a volume only from Docker API 1.45 on.
func TestTheDaemonMountsVolumeFoldersFromAPI145On(t *testing.T) {
	answers := map[string]bool{"1.44": false, "1.45": true, "1.57": true}

	for apiVersion, wanted := range answers {
		daemon := dockermock.Start(t, recordedImage)
		daemon.APIVersion = apiVersion
		containers, err := containersRecordedInto(daemon.Host(), containedSubpathRules(), recordedRun(t, false))
		if err != nil {
			t.Fatal(err)
		}
		if supports := containers.SupportsVolumeSubpaths(context.Background()); supports != wanted {
			t.Errorf("a daemon of API %s mounts volume folders: %v", apiVersion, supports)
		}
	}
}
