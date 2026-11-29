//go:build !linux

package project

import (
	"os"
	"syscall"
)

// openedRootIdentity reads the identity of the opened root; this system names no mount id, so the mount is zero.
func openedRootIdentity(root string) (RootIdentity, error) {
	opened, err := os.Open(root)
	if err != nil {
		return RootIdentity{}, err
	}
	defer opened.Close()
	info, err := opened.Stat()
	if err != nil {
		return RootIdentity{}, err
	}
	status, isUnix := info.Sys().(*syscall.Stat_t)
	if !isUnix {
		return RootIdentity{}, ErrRootReplaced
	}
	return RootIdentity{Device: uint64(status.Dev), File: status.Ino}, nil
}
