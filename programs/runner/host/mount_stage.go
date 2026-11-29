package host

import (
	"github.com/moby/moby/api/types/mount"
)

// MountStage pins the source of each bind mount of a container before the daemon reads it, so a path swapped after
// it was checked cannot redirect the mount: the daemon gets the stage's own stable mount point in its place, held
// until the container is removed.
type MountStage interface {
	// Pin pins each source for the named container and answers the stable mount point of each, by source.
	Pin(container string, sources []string) (map[string]string, error)
	// Release drops every mount point pinned for the named container; one already released is done.
	Release(container string) error
}

// stageBinds pins the sources of the bind mounts and points each mount at its pinned mount point; with no stage the
// mounts stay as they are.
func stageBinds(stage MountStage, container string, mounts []mount.Mount) error {
	if stage == nil {
		return nil
	}
	sources := []string{}
	for _, mounted := range mounts {
		if mounted.Type == mount.TypeBind {
			sources = append(sources, mounted.Source)
		}
	}
	if len(sources) == 0 {
		return nil
	}
	pinned, err := stage.Pin(container, sources)
	if err != nil {
		return err
	}
	for index := range mounts {
		if mounts[index].Type == mount.TypeBind {
			mounts[index].Source = pinned[mounts[index].Source]
		}
	}
	return nil
}
