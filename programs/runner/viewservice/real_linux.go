//go:build linux

package viewservice

import (
	"context"
	"errors"
	"os"
	"path/filepath"
	"strings"

	"journal-runner/gitview"
)

// NewService is the service that builds views with gitview, mounts them with FUSE and is ready only while it shares
// dockerd's mount namespace, where the daemon resolves its bind sources.
func NewService(root string, roots []string, volumesRoot, stateRoot string) *Service {
	return &Service{
		Root:        root,
		Roots:       roots,
		VolumesRoot: volumesRoot,
		StateRoot:   stateRoot,
		Build: func(ctx context.Context, gitDir, branch, checkout, stateFolder string) (gitview.View, error) {
			repository, err := gitview.OpenRepository(ctx, gitDir)
			if err != nil {
				return gitview.View{}, err
			}
			if err := gitview.Eligibility(filepath.Dir(gitDir)); err != nil {
				return gitview.View{}, err
			}
			return gitview.NewView(ctx, repository, branch, checkout, stateFolder)
		},
		Mount: func(mountPoint string, view gitview.View) (Unmounter, error) {
			return gitview.Serve(mountPoint, view)
		},
		Ready: sharesDaemonMounts,
	}
}

// sharesDaemonMounts answers whether this process's mount namespace is dockerd's: a view mounted anywhere else is a
// folder the daemon never sees.
func sharesDaemonMounts() error {
	daemon, err := daemonProcess()
	if err != nil {
		return err
	}
	own, err := os.Readlink("/proc/self/ns/mnt")
	if err != nil {
		return err
	}
	theirs, err := os.Readlink(filepath.Join("/proc", daemon, "ns", "mnt"))
	if err != nil {
		return err
	}
	if own != theirs {
		return errors.New("the view service does not share the Docker daemon's mounts")
	}
	return nil
}

// daemonProcess is the process id of dockerd in this container.
func daemonProcess() (string, error) {
	entries, err := os.ReadDir("/proc")
	if err != nil {
		return "", err
	}
	for _, entry := range entries {
		name, err := os.ReadFile(filepath.Join("/proc", entry.Name(), "comm"))
		if err == nil && strings.TrimSpace(string(name)) == "dockerd" {
			return entry.Name(), nil
		}
	}
	return "", errors.New("no Docker daemon runs beside the view service")
}
