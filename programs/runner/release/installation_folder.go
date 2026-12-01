package release

import (
	"crypto/sha256"
	"encoding/hex"
	"path/filepath"
	"regexp"
)

// digestSuffix is the dash and eight hex digits InstallationFolder puts after the version.
var digestSuffix = regexp.MustCompile(`-[0-9a-f]{8}$`)

// InstallationFolder is where a release is sealed under the root: its version and the first eight hex digits of the
// program list's SHA-256, so a changed list seals a folder of its own beside the old one.
func InstallationFolder(root string, version string, programList []byte) string {
	digest := sha256.Sum256(programList)

	return filepath.Join(root, "releases", version+"-"+hex.EncodeToString(digest[:])[:8])
}

// InstallationVersion is the version an installation folder was sealed for: its name without the program list's
// digest, the release the journal published and an upgrade waits on.
func InstallationVersion(folder string) string {
	return digestSuffix.ReplaceAllString(filepath.Base(folder), "")
}
