package viewservice

import (
	"bufio"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"fmt"
	"io"
	"os"
	"path/filepath"
	"regexp"
	"strings"
)

// preparedRoot is the folder the preparation (workspace-worktree.sh) ran its Git in, which every checkout's .git file
// and receipt name.
const preparedRoot = "/workspace"

// plainVolume is a daemon volume name the service resolves under the daemon's volumes, never a path.
var plainVolume = regexp.MustCompile(`^[A-Za-z0-9][A-Za-z0-9_.-]{0,254}$`)

// plainReservation is a reservation key, environment and agent, as the preparation checks each id.
var plainReservation = regexp.MustCompile(`^[A-Za-z0-9_-]{1,64}/[A-Za-z0-9_-]{1,64}$`)

// verifiedCheckout is a writer's checkout the service checked against its own preparation: the source's Git folder,
// the checkout's own admin folder there, its folder in the source and the state folder its view keeps.
type verifiedCheckout struct {
	gitDir      string
	adminDir    string
	stateFolder string
}

// verify derives a checkout from the source and reservation alone and refuses anything its preparation did not
// make: a symbolic link, a receipt of another agent, branch or folder, or a .git file naming another record.
func (service *Service) verify(serve ServeRequest) (verifiedCheckout, error) {
	if !plainReservation.MatchString(serve.Reservation) {
		return verifiedCheckout{}, fmt.Errorf("the reservation %q is not an environment and an agent", serve.Reservation)
	}
	agent := serve.Reservation[strings.Index(serve.Reservation, "/")+1:]
	branch := "journal/" + serve.Reservation
	checkout := ".journal/worktrees/" + serve.Reservation
	if serve.Branch != "refs/heads/"+branch || serve.Checkout != checkout {
		return verifiedCheckout{}, errors.New("the branch or checkout is not the reservation's own")
	}
	root, sourceKey, err := service.sourceRoot(serve)
	if err != nil {
		return verifiedCheckout{}, err
	}
	gitDir := filepath.Join(root, ".git")
	adminDir := filepath.Join(gitDir, "worktrees", agent)
	for _, folder := range []string{gitDir, adminDir} {
		if err := assertRealFolder(folder); err != nil {
			return verifiedCheckout{}, err
		}
	}
	receipt, err := readReceipt(filepath.Join(root, checkout+".receipt"))
	if err != nil {
		return verifiedCheckout{}, err
	}
	if receipt["owner"] != agent || receipt["branch"] != branch || receipt["checkout"] != preparedRoot+"/"+checkout ||
		receipt["state"] != "ready" {
		return verifiedCheckout{}, errors.New("the checkout's receipt is not this reservation's, or not ready")
	}
	if err := assertPointsAt(filepath.Join(root, checkout, ".git"), preparedRoot+"/.git/worktrees/"+agent); err != nil {
		return verifiedCheckout{}, err
	}
	return verifiedCheckout{
		gitDir:      gitDir,
		adminDir:    adminDir,
		stateFolder: filepath.Join(service.StateRoot, sourceKey, serve.Reservation),
	}, nil
}

// sourceRoot is the source's folder as the daemon holds it: a named volume's data, or a bind root under the roots
// the service may serve; exactly one of them.
func (service *Service) sourceRoot(serve ServeRequest) (string, string, error) {
	if (serve.Volume == "") == (serve.BindRoot == "") {
		return "", "", errors.New("a view names exactly one source, a volume or a bind root")
	}
	if serve.Volume != "" {
		if !plainVolume.MatchString(serve.Volume) {
			return "", "", fmt.Errorf("the volume %q is not one plain name", serve.Volume)
		}
		return filepath.Join(service.VolumesRoot, serve.Volume, "_data"), "volume-" + serve.Volume, nil
	}
	if err := service.assertServable(serve.BindRoot); err != nil {
		return "", "", err
	}
	digest := sha256.Sum256([]byte(serve.BindRoot))
	return serve.BindRoot, "bind-" + hex.EncodeToString(digest[:8]), nil
}

// assertRealFolder refuses a missing folder and a symbolic link in its place.
func assertRealFolder(folder string) error {
	info, err := os.Lstat(folder)
	if err != nil || !info.IsDir() {
		return fmt.Errorf("%s is not a folder of the prepared source", folder)
	}
	return nil
}

// readReceipt reads a regular receipt file's key=value lines, refusing a symbolic link.
func readReceipt(path string) (map[string]string, error) {
	info, err := os.Lstat(path)
	if err != nil || !info.Mode().IsRegular() {
		return nil, errors.New("the checkout has no receipt of its preparation")
	}
	file, err := os.Open(path)
	if err != nil {
		return nil, err
	}
	defer file.Close()
	fields := map[string]string{}
	lines := bufio.NewScanner(io.LimitReader(file, 4096))
	for lines.Scan() {
		if key, value, isField := strings.Cut(lines.Text(), "="); isField {
			if _, isKnown := fields[key]; !isKnown {
				fields[key] = value
			}
		}
	}
	return fields, nil
}

// assertPointsAt refuses a checkout whose .git file is a link, or names another record than its own.
func assertPointsAt(dotGit, record string) error {
	info, err := os.Lstat(dotGit)
	if err != nil || !info.Mode().IsRegular() {
		return errors.New("the checkout's .git is not a plain file")
	}
	content, err := os.ReadFile(dotGit)
	if err != nil {
		return err
	}
	if strings.TrimSpace(string(content)) != "gitdir: "+record {
		return errors.New("the checkout's .git names another record than its own")
	}
	return nil
}
