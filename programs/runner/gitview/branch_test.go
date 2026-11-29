package gitview

import (
	"bytes"
	"compress/zlib"
	"context"
	"errors"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
)

const assignedBranch = "refs/heads/journal/01JENV/01JAGENT"

// gitIn runs Git in the work tree and answers what it printed, trimmed.
func gitIn(t *testing.T, folder string, arguments ...string) string {
	t.Helper()
	command := exec.Command("git", append([]string{"-C", folder, "-c", "user.name=Test", "-c", "user.email=test@example.com"}, arguments...)...)
	output, err := command.Output()
	if err != nil {
		t.Fatalf("git %v: %v", arguments, err)
	}
	return strings.TrimSpace(string(output))
}

// repositoryWithBranch is a repository whose assigned branch points at its first commit, opened as the view's
// trusted side opens it.
func repositoryWithBranch(t *testing.T) (string, Repository) {
	t.Helper()
	root := repository(t)
	gitIn(t, root, "branch", "journal/01JENV/01JAGENT")
	opened, err := OpenRepository(context.Background(), filepath.Join(root, ".git"))
	if err != nil {
		t.Fatal(err)
	}
	return root, opened
}

// commitOnBranchFrom makes a commit on top of the base without moving any ref, as a writer's Git does before it
// takes the branch's lock.
func commitOnBranchFrom(t *testing.T, root, base, message string) string {
	t.Helper()
	tree := gitIn(t, root, "rev-parse", base+"^{tree}")
	return gitIn(t, root, "commit-tree", tree, "-p", base, "-m", message)
}

// A lock that samples the branch, then publishes a commit on top of it, moves the branch.
func TestALockPublishesACommitOnTopOfTheTipItSampled(t *testing.T) {
	root, opened := repositoryWithBranch(t)
	ctx := context.Background()
	lock, err := LockBranch(ctx, opened, assignedBranch)
	if err != nil {
		t.Fatal(err)
	}
	next := commitOnBranchFrom(t, root, lock.Tip(), "Work.")

	if err := lock.Publish(ctx, []byte(next+"\n")); err != nil {
		t.Fatal(err)
	}
	if tip := gitIn(t, root, "rev-parse", assignedBranch); tip != next {
		t.Fatalf("the branch is at %s, not the published %s", tip, next)
	}
}

// A host commit that moved the branch after the lock sampled it survives: the lock's publication is refused as stale.
func TestAHostCommitAfterTheLockSurvivesAndThePublicationIsStale(t *testing.T) {
	root, opened := repositoryWithBranch(t)
	ctx := context.Background()
	lock, err := LockBranch(ctx, opened, assignedBranch)
	if err != nil {
		t.Fatal(err)
	}
	hostCommit := commitOnBranchFrom(t, root, lock.Tip(), "On the host.")
	gitIn(t, root, "update-ref", assignedBranch, hostCommit)
	writerCommit := commitOnBranchFrom(t, root, lock.Tip(), "In the container.")

	if err := lock.Publish(ctx, []byte(writerCommit+"\n")); !errors.Is(err, ErrStaleTip) {
		t.Fatalf("a stale publication answered %v", err)
	}
	if tip := gitIn(t, root, "rev-parse", assignedBranch); tip != hostCommit {
		t.Fatalf("the host's commit was lost: the branch is at %s", tip)
	}
}

// Contents that are not one commit id and a line break, or a symbolic branch, are refused.
func TestALockRefusesWhatIsNoCommitAndASymbolicBranch(t *testing.T) {
	root, opened := repositoryWithBranch(t)
	ctx := context.Background()
	lock, err := LockBranch(ctx, opened, assignedBranch)
	if err != nil {
		t.Fatal(err)
	}
	tree := gitIn(t, root, "rev-parse", "HEAD^{tree}")
	for name, contents := range map[string]string{
		"no line break": lock.Tip(),
		"a tree":        tree + "\n",
		"all zeros":     strings.Repeat("0", opened.DigestWidth) + "\n",
		"not hex":       strings.Repeat("z", opened.DigestWidth) + "\n",
	} {
		if err := lock.Publish(ctx, []byte(contents)); !errors.Is(err, ErrInvalidTip) {
			t.Errorf("%s answered %v", name, err)
		}
	}

	gitIn(t, root, "symbolic-ref", "refs/heads/journal/01JENV/alias", assignedBranch)
	if _, err := LockBranch(ctx, opened, "refs/heads/journal/01JENV/alias"); !errors.Is(err, ErrSymbolicBranch) {
		t.Fatalf("a symbolic branch was locked: %v", err)
	}
}

// A loose object whose bytes are its id is published through Git; one whose digest or header lies is refused.
func TestALooseObjectIsPublishedOnlyWhenItIsTheObjectItsNameSays(t *testing.T) {
	root, opened := repositoryWithBranch(t)
	ctx := context.Background()
	writer := ObjectWriter{Repository: opened, MostBytes: 1 << 20}
	content := []byte("a new file\n")
	id := writer.digestOf("blob", content)

	if err := writer.Publish(ctx, id, deflated(t, "blob 11\x00a new file\n")); err != nil {
		t.Fatal(err)
	}
	if read := gitIn(t, root, "cat-file", "-p", id); read != "a new file" {
		t.Fatalf("the published object reads %q", read)
	}
	if err := writer.Publish(ctx, id, deflated(t, "blob 11\x00a new file\n")); err != nil {
		t.Fatalf("publishing the same object again was refused: %v", err)
	}

	for name, raw := range map[string]string{
		"another digest":  "blob 11\x00another one\n",
		"a padded size":   "blob 011\x00a new file\n",
		"a wrong size":    "blob 12\x00a new file\n",
		"an unknown type": "note 11\x00a new file\n",
	} {
		if err := writer.Publish(ctx, id, deflated(t, raw)); !errors.Is(err, ErrInvalidObject) {
			t.Errorf("%s answered %v", name, err)
		}
	}
	if err := writer.Publish(ctx, id, []byte("not zlib")); !errors.Is(err, ErrInvalidObject) {
		t.Errorf("bytes that are not zlib answered %v", err)
	}
}

func deflated(t *testing.T, raw string) []byte {
	t.Helper()
	var compressed bytes.Buffer
	writer := zlib.NewWriter(&compressed)
	if _, err := writer.Write([]byte(raw)); err != nil {
		t.Fatal(err)
	}
	if err := writer.Close(); err != nil {
		t.Fatal(err)
	}
	return compressed.Bytes()
}
