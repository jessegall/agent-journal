//go:build linux

package project

import "golang.org/x/sys/unix"

// openedRootIdentity reads the identity from a handle of the root opened without following a link, with the id of
// the mount the root lies on.
func openedRootIdentity(root string) (RootIdentity, error) {
	handle, err := unix.Open(root, unix.O_PATH|unix.O_DIRECTORY|unix.O_NOFOLLOW|unix.O_CLOEXEC, 0)
	if err != nil {
		return RootIdentity{}, err
	}
	defer unix.Close(handle)
	var status unix.Statx_t
	if err := unix.Statx(handle, "", unix.AT_EMPTY_PATH, unix.STATX_INO|unix.STATX_MNT_ID, &status); err != nil {
		return RootIdentity{}, err
	}
	return RootIdentity{
		Device: unix.Mkdev(status.Dev_major, status.Dev_minor),
		File:   status.Ino,
		Mount:  status.Mnt_id,
	}, nil
}
