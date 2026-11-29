//go:build linux

package host

import (
	"context"
	"errors"
	"fmt"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"sync"

	"github.com/moby/moby/client"
	"golang.org/x/sys/unix"
)

// ErrStageUnsupported refuses a daemon the stage cannot pin mounts for: one that does not share this machine's
// mount namespace, such as Docker Desktop or a remote daemon. A writable worktree is not offered there.
var ErrStageUnsupported = errors.New("the Docker daemon does not see this machine's mounts, so no mount can be pinned")

// WorktreeStage pins each bind mount's source by its checked handle into a runner-owned folder the daemon sees: the
// source is opened without following a link, its mount tree cloned without the mounts nested inside it, and the
// clone moved onto a private mount point, so swapping the path afterwards redirects nothing.
type WorktreeStage struct {
	// Root is the runner-owned folder the daemon sees that holds every pinned mount point, one folder a container.
	Root string

	mutex  sync.Mutex
	pinned map[string][]string
}

// NewWorktreeStage is the stage for the daemon, refusing one that does not share this machine's mounts.
func NewWorktreeStage(ctx context.Context, daemon *client.Client, root string) (*WorktreeStage, error) {
	answered, err := daemon.Info(ctx, client.InfoOptions{})
	if err != nil {
		return nil, unreachable(err)
	}
	isDesktop := strings.Contains(answered.Info.OperatingSystem, "Docker Desktop")
	isLocal := strings.HasPrefix(daemon.DaemonHost(), "unix://")
	if isDesktop || !isLocal {
		return nil, ErrStageUnsupported
	}
	if err := os.MkdirAll(root, 0o700); err != nil {
		return nil, err
	}
	return &WorktreeStage{Root: root, pinned: map[string][]string{}}, nil
}

func (stage *WorktreeStage) Pin(container string, sources []string) (map[string]string, error) {
	if !plainName.MatchString(container) {
		return nil, fmt.Errorf("the container name %q is not one plain name", container)
	}
	stage.mutex.Lock()
	defer stage.mutex.Unlock()
	folder := filepath.Join(stage.Root, container)
	if err := os.Mkdir(folder, 0o700); err != nil {
		return nil, err
	}
	points := map[string]string{}
	for index, source := range sources {
		point := filepath.Join(folder, strconv.Itoa(index))
		if err := pinOnto(source, point); err != nil {
			stage.releaseLocked(container, folder)
			return nil, fmt.Errorf("the mount source %s cannot be pinned: %w", source, err)
		}
		stage.pinned[container] = append(stage.pinned[container], point)
		points[source] = point
	}
	return points, nil
}

func (stage *WorktreeStage) Release(container string) error {
	stage.mutex.Lock()
	defer stage.mutex.Unlock()
	return stage.releaseLocked(container, filepath.Join(stage.Root, container))
}

func (stage *WorktreeStage) releaseLocked(container, folder string) error {
	var failed error
	for _, point := range stage.pinned[container] {
		if err := unix.Unmount(point, unix.MNT_DETACH); err != nil && !errors.Is(err, unix.EINVAL) {
			failed = errors.Join(failed, err)
			continue
		}
		_ = os.Remove(point)
	}
	delete(stage.pinned, container)
	if failed == nil {
		_ = os.Remove(folder)
	}
	return failed
}

// pinOnto clones the mount tree of the source, opened without following a link and without the mounts nested
// inside it, and moves the clone onto a new mount point of the same kind.
func pinOnto(source, point string) error {
	handle, err := unix.Open(source, unix.O_PATH|unix.O_NOFOLLOW|unix.O_CLOEXEC, 0)
	if err != nil {
		return err
	}
	defer unix.Close(handle)
	var status unix.Stat_t
	if err := unix.Fstat(handle, &status); err != nil {
		return err
	}
	switch status.Mode & unix.S_IFMT {
	case unix.S_IFDIR:
		err = os.Mkdir(point, 0o700)
	case unix.S_IFREG:
		err = os.WriteFile(point, nil, 0o600)
	default:
		return errors.New("it is neither a folder nor a file")
	}
	if err != nil {
		return err
	}
	tree, err := unix.OpenTree(handle, "", unix.OPEN_TREE_CLONE|unix.OPEN_TREE_CLOEXEC|unix.AT_EMPTY_PATH)
	if err != nil {
		_ = os.Remove(point)
		return err
	}
	defer unix.Close(tree)
	if err := unix.MoveMount(tree, "", unix.AT_FDCWD, point, unix.MOVE_MOUNT_F_EMPTY_PATH); err != nil {
		_ = os.Remove(point)
		return err
	}
	return nil
}
