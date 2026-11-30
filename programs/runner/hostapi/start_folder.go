package hostapi

import (
	"errors"
	"fmt"
	"io/fs"
	"os"
	"path/filepath"
	"strings"
)

func (table *ProcessTable) makeStartFolder(folder string) error {
	if !filepath.IsAbs(folder) || filepath.Clean(folder) != folder {
		return errors.New("the start folder must be an absolute, clean path")
	}
	for _, base := range table.startRoots {
		if !filepath.IsAbs(base) {
			continue
		}
		relative, err := filepath.Rel(base, folder)
		if err != nil || !filepath.IsLocal(relative) {
			continue
		}
		root, err := os.OpenRoot(base)
		if err != nil {
			return err
		}
		defer root.Close()
		return makeFolderUnder(root, relative)
	}
	return errors.New("the start folder is outside the host's permitted start roots")
}

func makeFolderUnder(root *os.Root, relative string) error {
	var prefix string
	for _, part := range strings.Split(relative, string(filepath.Separator)) {
		prefix = filepath.Join(prefix, part)
		entry, err := root.Lstat(prefix)
		if errors.Is(err, fs.ErrNotExist) {
			break
		}
		if err != nil {
			return err
		}
		if !entry.IsDir() {
			return fmt.Errorf("%s is not a directory", prefix)
		}
	}
	return root.MkdirAll(relative, 0o700)
}
