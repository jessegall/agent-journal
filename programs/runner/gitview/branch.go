package gitview

import (
	"context"
	"errors"
	"fmt"
	"strings"
)

var (
	// ErrStaleTip refuses a publication whose expected old tip is no longer the branch's: someone else moved it.
	// The view answers it as EAGAIN, and never retries against the fresh tip.
	ErrStaleTip = errors.New("the branch moved since its lock was taken")
	// ErrInvalidTip refuses lock contents that are not one object id and a line break, or name no commit whose
	// objects are all there.
	ErrInvalidTip = errors.New("the lock does not hold a complete commit")
	// ErrSymbolicBranch refuses an assigned branch that is a symbolic ref.
	ErrSymbolicBranch = errors.New("the assigned branch is a symbolic ref")
)

// BranchLock is one exclusive lock of the assigned branch: the tip it sampled once when the lock was made, which
// branch reads see while it is held, and the one publication its rename onto the branch may make.
type BranchLock struct {
	repository Repository
	ref        string
	previous   string
}

// LockBranch takes the lock of the assigned branch, sampling its authoritative tip once.
func LockBranch(ctx context.Context, repository Repository, ref string) (BranchLock, error) {
	if _, err := repository.git(ctx, nil, "symbolic-ref", "--quiet", ref); err == nil {
		return BranchLock{}, ErrSymbolicBranch
	}
	tip, err := repository.git(ctx, nil, "rev-parse", "--verify", "--quiet", ref+"^{commit}")
	if err != nil {
		return BranchLock{}, fmt.Errorf("the branch %s has no commit: %w", ref, err)
	}
	return BranchLock{repository: repository, ref: ref, previous: tip}, nil
}

// Tip is the tip the lock sampled, which a read of the branch sees while the lock is held.
func (lock BranchLock) Tip() string {
	return lock.previous
}

// MostBytes is the most a lock file may hold: one object id of the repository's hash and a line break.
func (lock BranchLock) MostBytes() int {
	return lock.repository.DigestWidth + 1
}

// Publish moves the branch to the commit the lock holds, only if the branch still points at the sampled tip; it
// answers only once Git took the transaction. A stale tip is told apart from any other failure.
func (lock BranchLock) Publish(ctx context.Context, contents []byte) error {
	width := lock.repository.DigestWidth
	if len(contents) != width+1 || contents[width] != '\n' {
		return ErrInvalidTip
	}
	next := string(contents[:width])
	if strings.Trim(next, "0123456789abcdef") != "" || strings.Trim(next, "0") == "" {
		return ErrInvalidTip
	}
	if err := lock.repository.assertCompleteCommit(ctx, next, lock.previous); err != nil {
		return err
	}
	if _, err := lock.repository.git(ctx, nil, "update-ref", "--no-deref", lock.ref, next, lock.previous); err != nil {
		current, readErr := lock.repository.git(ctx, nil, "rev-parse", "--verify", "--quiet", lock.ref)
		if readErr == nil && current != lock.previous {
			return ErrStaleTip
		}
		return fmt.Errorf("git did not move the branch: %w", err)
	}
	return nil
}
