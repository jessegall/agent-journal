// Package gitview judges whether a repository can be worked in through a scoped view of its Git folder, and writes
// the fixed configuration such a view serves in place of the repository's own. A repository that needs more than the
// view can serve, such as objects borrowed from another repository, included configuration or filters that run
// programs, is not eligible, and the refusal says why.
package gitview

import (
	"bytes"
	"errors"
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
)

// Ineligible refuses a repository the scoped view cannot serve, with the reason a person reads.
type Ineligible struct {
	Reason string
}

func (refusal Ineligible) Error() string {
	return "the repository cannot be worked in through a scoped view: " + refusal.Reason
}

// unservedSettings are the configuration names, lower case and by prefix, whose meaning the fixed configuration of
// the view would drop or that run a program: the repository needs them, so the view cannot serve it.
var unservedSettings = []struct{ prefix, reason string }{
	{"include.", "it includes other configuration files"},
	{"includeif.", "it includes other configuration files"},
	{"filter.", "it runs filter programs on its files"},
	{"core.worktree", "it names its own work tree"},
	{"extensions.worktreeconfig", "it keeps configuration per worktree"},
	{"core.alternaterefscommand", "it runs a program to list borrowed refs"},
}

// Eligibility is nil for a repository whose root is the top of its own work tree and that a scoped view can serve;
// otherwise an Ineligible with its reason.
func Eligibility(root string) error {
	top, err := git(root, "rev-parse", "--show-toplevel")
	if err != nil || top != filepath.Clean(root) {
		return Ineligible{Reason: "it is not the top of a Git work tree"}
	}
	common, err := git(root, "rev-parse", "--path-format=absolute", "--git-common-dir")
	if err != nil {
		return Ineligible{Reason: "its Git folder cannot be read"}
	}
	if _, err := os.Lstat(filepath.Join(common, "objects", "info", "alternates")); err == nil {
		return Ineligible{Reason: "it borrows objects from another repository"}
	}
	names, err := git(root, "config", "--local", "--list", "--name-only")
	if err != nil {
		return Ineligible{Reason: "its configuration cannot be read"}
	}
	for _, name := range strings.Split(names, "\n") {
		name = strings.ToLower(strings.TrimSpace(name))
		for _, unserved := range unservedSettings {
			if name != "" && strings.HasPrefix(name, unserved.prefix) {
				return Ineligible{Reason: unserved.reason}
			}
		}
	}
	return nil
}

// Configuration is the fixed configuration the view serves in place of the repository's own: the repository's
// format and object format kept, no hooks, no file monitor, no reflogs and no background maintenance.
func Configuration(root string) (string, error) {
	version, _ := git(root, "config", "--local", "--get", "core.repositoryformatversion")
	format, _ := git(root, "config", "--local", "--get", "extensions.objectformat")
	return configurationText(version, format)
}

// configurationText is the fixed configuration for a repository of the format version and object format given.
func configurationText(version, format string) (string, error) {
	if version == "" {
		version = "0"
	}
	if strings.Trim(version, "0123456789") != "" || strings.Trim(format, "abcdefghijklmnopqrstuvwxyz0123456789") != "" {
		return "", errors.New("the repository's format is not plain")
	}
	var text strings.Builder
	fmt.Fprintf(&text, "[core]\n\trepositoryformatversion = %s\n\tbare = false\n", version)
	text.WriteString("\thooksPath = /dev/null\n\tfsmonitor = false\n\tlogAllRefUpdates = false\n")
	if format != "" {
		fmt.Fprintf(&text, "[extensions]\n\tobjectFormat = %s\n", format)
	}
	text.WriteString("[gc]\n\tauto = 0\n[maintenance]\n\tauto = false\n")
	return text.String(), nil
}

// git runs Git on the repository with a sanitized environment, no hooks and no global or system configuration, and
// answers what it printed without its last line break.
func git(root string, arguments ...string) (string, error) {
	command := exec.Command("git", append([]string{"-C", root, "-c", "core.hooksPath=/dev/null",
		"-c", "core.fsmonitor=false"}, arguments...)...)
	command.Env = sanitizedEnvironment()
	var output bytes.Buffer
	command.Stdout = &output
	err := command.Run()
	return strings.TrimRight(output.String(), "\n"), err
}
