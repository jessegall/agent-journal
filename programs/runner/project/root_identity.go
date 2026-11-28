package project

import (
	"errors"
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
)

var (
	// ErrRootReplaced refuses a folder whose root is no longer the folder that was connected: the same path now names
	// another folder, or another filesystem was mounted there.
	ErrRootReplaced = errors.New("this folder's root was replaced since it was connected")
	// ErrJournalFolderUnsafe refuses a folder whose .journal is a link, or holds files Git tracks, so the journal's
	// private state would not be the folder's own.
	ErrJournalFolderUnsafe = errors.New("this folder's .journal is a link or holds tracked files")
)

// RootIdentity is the filesystem identity of an opened root: its device, its file id and the mount it lies on, so a
// folder swapped in under the same path is told apart.
type RootIdentity struct {
	Device uint64
	File   uint64
	Mount  uint64
}

// String is the identity as the journal keeps it: device, file and mount, separated by colons.
func (identity RootIdentity) String() string {
	return fmt.Sprintf("%d:%d:%d", identity.Device, identity.File, identity.Mount)
}

// IdentityOfRoot opens the root without following a link and answers its filesystem identity; a root that is a link
// is refused.
func IdentityOfRoot(root string) (RootIdentity, error) {
	info, err := os.Lstat(root)
	if err != nil {
		return RootIdentity{}, err
	}
	if info.Mode()&os.ModeSymlink != 0 || !info.IsDir() {
		return RootIdentity{}, ErrRootReplaced
	}
	return openedRootIdentity(root)
}

// AssertSameRoot refuses a root whose identity is not the one recorded when it was connected; a folder connected
// before identities were recorded has none to compare.
func (folder Folder) AssertSameRoot(recorded string) error {
	if recorded == "" {
		return nil
	}
	identity, err := IdentityOfRoot(folder.Root)
	if err != nil {
		return err
	}
	if identity.String() != recorded {
		return ErrRootReplaced
	}
	return nil
}

// assertSafeJournalFolder refuses a .journal that is a link or that holds files Git tracks; a folder without one is
// safe, as setup makes it private.
func (folder Folder) assertSafeJournalFolder() error {
	info, err := os.Lstat(folder.journalFolder())
	if errors.Is(err, os.ErrNotExist) {
		return nil
	}
	if err != nil {
		return err
	}
	if info.Mode()&os.ModeSymlink != 0 || !info.IsDir() {
		return ErrJournalFolderUnsafe
	}
	tracked, err := exec.Command("git", "-C", folder.Root, "ls-files", "--", journalFolderName).Output()
	if err == nil && strings.TrimSpace(string(tracked)) != "" {
		return ErrJournalFolderUnsafe
	}
	return nil
}

// RetainedWorktrees are the worktrees kept under the folder's .journal/worktrees, by environment and agent; a folder
// that keeps any keeps its ignore rule, so their files never show in the project's status.
func (folder Folder) RetainedWorktrees() []string {
	retained := []string{}
	environments, _ := os.ReadDir(filepath.Join(folder.journalFolder(), "worktrees"))
	for _, environment := range environments {
		if !environment.IsDir() {
			continue
		}
		agents, _ := os.ReadDir(filepath.Join(folder.journalFolder(), "worktrees", environment.Name()))
		for _, agent := range agents {
			if agent.IsDir() {
				retained = append(retained, filepath.Join(folder.journalFolder(), "worktrees", environment.Name(), agent.Name()))
			}
		}
	}
	return retained
}
