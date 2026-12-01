package gitview

import (
	"bytes"
	"context"
	"fmt"
	"io"
	"os"
	"os/exec"
	"strings"
)

// Repository is the authoritative Git folder of a repository as the trusted side of the view reaches it, and the
// width of its object ids. Only the view's own Git processes see it: no hooks, no global or system configuration,
// no replace refs and no network.
type Repository struct {
	GitDir      string
	DigestWidth int
}

// OpenRepository opens the Git folder, refusing an object format the view does not serve.
func OpenRepository(ctx context.Context, gitDir string) (Repository, error) {
	repository := Repository{GitDir: gitDir}
	format, err := repository.git(ctx, nil, "rev-parse", "--show-object-format")
	if err != nil {
		return Repository{}, fmt.Errorf("the Git folder %s cannot be read: %w", gitDir, err)
	}
	switch format {
	case "sha1":
		repository.DigestWidth = 40
	case "sha256":
		repository.DigestWidth = 64
	default:
		return Repository{}, Ineligible{Reason: "its object format " + format + " is not served"}
	}
	return repository, nil
}

// assertCompleteCommit refuses a candidate tip that is no commit, or whose objects since the previous tip are not
// all there.
func (repository Repository) assertCompleteCommit(ctx context.Context, candidate, previous string) error {
	if objectType, err := repository.git(ctx, nil, "cat-file", "-t", candidate); err != nil || objectType != "commit" {
		return ErrInvalidTip
	}
	if _, err := repository.git(ctx, nil, "rev-list", "--objects", "--missing=error", candidate, "--not", previous); err != nil {
		return ErrInvalidTip
	}
	return nil
}

// git runs Git on the Git folder with the input given and answers what it printed without its last line break.
func (repository Repository) git(ctx context.Context, input io.Reader, arguments ...string) (string, error) {
	command := exec.CommandContext(ctx, "git", append([]string{"--git-dir=" + repository.GitDir,
		"-c", "core.hooksPath=/dev/null", "-c", "core.fsmonitor=false"}, arguments...)...)
	command.Env = sanitizedEnvironment()
	command.Stdin = input
	var output, complaint bytes.Buffer
	command.Stdout = &output
	command.Stderr = &complaint
	if err := command.Run(); err != nil {
		return "", fmt.Errorf("%w: %s", err, strings.TrimSpace(complaint.String()))
	}
	return strings.TrimRight(output.String(), "\n"), nil
}

// sanitizedEnvironment is the whole environment a view's Git process gets: a path, an empty home, no global or
// system configuration, no replace refs, no protocol and no prompt.
func sanitizedEnvironment() []string {
	return []string{"PATH=/usr/local/bin:/usr/bin:/bin", "HOME=" + os.TempDir(), "GIT_CONFIG_NOSYSTEM=1",
		"GIT_CONFIG_GLOBAL=/dev/null", "GIT_NO_REPLACE_OBJECTS=1", "GIT_ALLOW_PROTOCOL=", "GIT_OPTIONAL_LOCKS=0",
		"GIT_TERMINAL_PROMPT=0", "LC_ALL=C"}
}
