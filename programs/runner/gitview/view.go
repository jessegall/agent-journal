package gitview

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"slices"
	"strings"
)

// checkoutFiles are the files of a checkout's own Git record a writer's Git may write beside its index, by name; any
// other name is refused.
var checkoutFiles = []string{"ORIG_HEAD", "COMMIT_EDITMSG", "AUTO_MERGE", "MERGE_MSG"}

// View is the Git folder one worktree writer sees at its checkout's backlink: a synthetic record of the checkout
// whose HEAD names only its assigned branch, the checkout's own durable index, a fixed configuration, the history
// read-only, its new objects checked before they are published, and its branch moved only by its own lock.
type View struct {
	Repository Repository
	// Branch is the assigned branch's full ref, from the checkout's durable reservation.
	Branch string
	// Checkout is the checkout's folder as the writer's Git sees it, which the record's backlink names.
	Checkout string
	// StateFolder is the runner's private folder of the checkout: its index, its own record files and the staging
	// of new objects.
	StateFolder string
	// Configuration is the fixed configuration the view serves in place of the repository's own.
	Configuration string
	// ObjectMostBytes is the most one new object may hold.
	ObjectMostBytes int64
}

// NewView is the view of the checkout on its assigned branch, refusing a symbolic or missing branch; its private
// folders are made, the checkout's index kept as it is when there is one.
func NewView(ctx context.Context, repository Repository, branch, checkout, stateFolder string) (View, error) {
	if !strings.HasPrefix(branch, "refs/heads/") {
		return View{}, fmt.Errorf("the assigned branch %s is not a branch", branch)
	}
	if _, err := LockBranch(ctx, repository, branch); err != nil {
		return View{}, err
	}
	configuration, err := ConfigurationOfGitDir(ctx, repository)
	if err != nil {
		return View{}, err
	}
	for _, folder := range []string{stateFolder, filepath.Join(stateFolder, "staging")} {
		if err := os.MkdirAll(folder, 0o700); err != nil {
			return View{}, err
		}
	}
	return View{Repository: repository, Branch: branch, Checkout: checkout, StateFolder: stateFolder,
		Configuration: configuration, ObjectMostBytes: 256 << 20}, nil
}

// head is the checkout's HEAD: its assigned branch, never anything else.
func (view View) head() []byte {
	return []byte("ref: " + view.Branch + "\n")
}

// backlink is the checkout's .git file as Git expects the record to name it.
func (view View) backlink() []byte {
	return []byte(filepath.Join(view.Checkout, ".git") + "\n")
}

func (view View) indexPath() string {
	return filepath.Join(view.StateFolder, "index")
}

func (view View) checkoutFilePath(name string) string {
	return filepath.Join(view.StateFolder, name)
}

func (view View) stagingFolder() string {
	return filepath.Join(view.StateFolder, "staging")
}

// isCheckoutFile is whether the name is one of the checkout's own record files a writer may write.
func isCheckoutFile(name string) bool {
	return slices.Contains(checkoutFiles, name)
}

// refs are the repository's refs with their tips, read through Git, so packed refs show as files and no raw
// packed-refs file is served.
func (view View) refs(ctx context.Context) (map[string]string, error) {
	listed, err := view.Repository.git(ctx, nil, "for-each-ref", "--format=%(refname) %(objectname)")
	if err != nil {
		return nil, err
	}
	refs := map[string]string{}
	for _, line := range strings.Split(listed, "\n") {
		if name, tip, found := strings.Cut(line, " "); found {
			refs[name] = tip
		}
	}
	return refs, nil
}

// ConfigurationOfGitDir is the fixed configuration of the repository the Git folder holds, as Configuration writes it.
func ConfigurationOfGitDir(ctx context.Context, repository Repository) (string, error) {
	version, _ := repository.git(ctx, nil, "config", "--get", "core.repositoryformatversion")
	format, _ := repository.git(ctx, nil, "config", "--get", "extensions.objectformat")
	return configurationText(version, format)
}
