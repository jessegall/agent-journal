// Package mountcheck lists the project folders mounted in an agent's container and whether each is writable, read
// from the kernel's own mount table, so the journal can prove a start holds exactly the access its grants give.
package mountcheck

import (
	"bufio"
	"io"
	"sort"
	"strings"
)

// ProjectsFolder is where every granted project is mounted in an agent's container.
const ProjectsFolder = "/projects"

// Mount is one project folder and whether the container may write to it.
type Mount struct {
	Project    string
	IsWritable bool
}

// Line is the mount as journal-check prints it: the project and rw or ro.
func (m Mount) Line() string {
	if m.IsWritable {
		return m.Project + " rw"
	}

	return m.Project + " ro"
}

// ProjectMounts reads a mountinfo table and answers each mount directly under the projects folder, by project.
func ProjectMounts(mountinfo io.Reader) []Mount {
	var mounts []Mount
	scanner := bufio.NewScanner(mountinfo)

	for scanner.Scan() {
		fields := strings.Fields(scanner.Text())
		// mountinfo: id parent major:minor root mount-point options ...
		if len(fields) < 6 {
			continue
		}

		project, isProject := strings.CutPrefix(fields[4], ProjectsFolder+"/")
		if !isProject || project == "" || strings.Contains(project, "/") {
			continue
		}

		mounts = append(mounts, Mount{Project: project, IsWritable: !hasOption(fields[5], "ro")})
	}

	sort.Slice(mounts, func(first, second int) bool { return mounts[first].Project < mounts[second].Project })

	return mounts
}

func hasOption(options string, wanted string) bool {
	for _, option := range strings.Split(options, ",") {
		if option == wanted {
			return true
		}
	}

	return false
}
