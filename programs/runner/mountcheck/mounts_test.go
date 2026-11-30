package mountcheck

import (
	"strings"
	"testing"
)

// TestEachProjectMountIsListedWithItsMode lists only the folders mounted directly under /projects, sorted, each read
// only when the kernel mounted it ro, and leaves every other mount out.
func TestEachProjectMountIsListedWithItsMode(t *testing.T) {
	table := strings.Join([]string{
		"36 35 98:0 / / rw,relatime - overlay overlay rw",
		"40 36 254:1 /data/shop /projects/01shop rw,relatime - ext4 /dev/vda1 rw",
		"41 36 254:1 /data/atlas /projects/01atlas ro,relatime - ext4 /dev/vda1 rw",
		"42 36 254:1 /data/atlas/sub /projects/01atlas/sub ro,relatime - ext4 /dev/vda1 rw",
		"43 36 0:52 / /workspace rw,relatime - overlay overlay rw",
	}, "\n")

	var lines []string
	for _, mount := range ProjectMounts(strings.NewReader(table)) {
		lines = append(lines, mount.Line())
	}

	if got, want := strings.Join(lines, "\n"), "01atlas ro\n01shop rw"; got != want {
		t.Fatalf("listed %q, want %q", got, want)
	}
}
