package hostapi

import (
	"os"
	"path/filepath"
	"strings"
)

// contentOf is what the host writes for the file: a template with its placeholders filled.
func (file PlanFile) contentOf(placeholders Placeholders) (string, error) {
	if !file.Template {
		return file.Content, nil
	}
	return placeholders.Fill(file.Content)
}

// filesFolderName is the placeholder name of a process's own files folder.
const filesFolderName = "files"

// writePlanFiles writes the plan's files and makes its folders inside the process's own folder, merges its state files
// for the folder the process starts in, and answers the plan filled as PrepareOpenPlan fills it, with each variable it
// inherits that the host has.
func writePlanFiles(stateFolder, processID string, plan OpenPlan, hostNames map[string]string) (OpenPlan, error) {
	filled, err := PrepareOpenPlan(filepath.Join(stateFolder, "processes", processID), plan, hostNames)
	if err != nil {
		return plan, err
	}
	if err := MergeStateFiles(filled.StateFiles, filled.Folder); err != nil {
		return plan, err
	}
	// The host's own values are added after filling, so a value of the host is never read as a placeholder.
	for _, name := range plan.Inherit {
		if value, isSet := os.LookupEnv(name); isSet {
			filled.Environment = append(filled.Environment, name+"="+value)
		}
	}
	return filled, nil
}

// PrepareOpenPlan writes the plan's files and makes its folders inside the process folder, private to the user, and
// answers the plan with those folders and the host's names filled in its argv, restart argv, environment, kept and
// state files and container mount sources. A device that runs a journal's plan on its owner's own terminal prepares it
// the same way; whoever starts the process merges the state files, as it knows the folder the process starts in.
func PrepareOpenPlan(processFolder string, plan OpenPlan, hostNames map[string]string) (OpenPlan, error) {
	folders := map[string]string{}
	names := append([]string{filesFolderName}, plan.Folders...)
	if len(plan.SideSockets) > 0 {
		names = append(names, sideSocketsFolderName)
	}
	for _, name := range names {
		if !isPlainName(name) {
			return plan, RefusalError{Refusal: Unsafe, Reason: "the plan folder name " + name + " is not a plain name"}
		}
		folders[name] = filepath.Join(processFolder, name)
		if err := os.MkdirAll(folders[name], 0o700); err != nil {
			return plan, err
		}
	}
	placeholders := Placeholders{Folders: folders, HostNames: hostNames}
	for _, file := range plan.Files {
		if !isInsidePath(file.Name) {
			return plan, RefusalError{Refusal: Unsafe, Reason: "the plan file name " + file.Name + " leaves its folder"}
		}
		content, err := file.contentOf(placeholders)
		if err != nil {
			return plan, err
		}
		target := filepath.Join(folders[filesFolderName], file.Name)
		if err := os.MkdirAll(filepath.Dir(target), 0o700); err != nil {
			return plan, err
		}
		if err := os.WriteFile(target, []byte(content), 0o600); err != nil {
			return plan, err
		}
	}
	return fillPlan(plan, placeholders)
}

// isInsidePath answers whether a path is relative, clean, inside its folder and its first part not hidden.
func isInsidePath(path string) bool {
	return path != "" && !filepath.IsAbs(path) && filepath.Clean(path) == path && path != ".." &&
		!strings.HasPrefix(path, "../") && !strings.HasPrefix(path, ".")
}

// isPlainName answers whether a name is one plain path part that is not hidden.
func isPlainName(name string) bool {
	return name != "" && name == filepath.Base(name) && !strings.HasPrefix(name, ".")
}

// fillPlan is the plan with its placeholders filled; an unknown placeholder refuses it.
func fillPlan(plan OpenPlan, placeholders Placeholders) (OpenPlan, error) {
	var err error
	if plan.Argv, err = fillAll(plan.Argv, placeholders); err != nil {
		return plan, err
	}
	if plan.RestartArgv, err = fillAll(plan.RestartArgv, placeholders); err != nil {
		return plan, err
	}
	if plan.Container != nil && placeholderPattern.MatchString(plan.restartFile().Folder) {
		return plan, RefusalError{
			Refusal: Unsafe,
			Reason:  "a container looks for its restart file inside itself, so its folder names no host placeholder",
		}
	}
	if restart := plan.restartFile(); restart.Folder != "" {
		if restart.Folder, err = placeholders.Fill(restart.Folder); err != nil {
			return plan, err
		}
		plan.RestartWhenFile = &restart
	}
	if plan.Environment, err = fillAll(plan.Environment, placeholders); err != nil {
		return plan, err
	}
	if plan.KeptFiles, err = fillAll(plan.KeptFiles, placeholders); err != nil {
		return plan, err
	}
	plan.StateFiles = append(plan.StateFiles[:0:0], plan.StateFiles...)
	for index := range plan.StateFiles {
		if plan.StateFiles[index].File, err = placeholders.Fill(plan.StateFiles[index].File); err != nil {
			return plan, err
		}
	}
	if plan.Container == nil {
		return plan, nil
	}
	container := *plan.Container
	container.Mounts = append(container.Mounts[:0:0], container.Mounts...)
	for index := range container.Mounts {
		if container.Mounts[index].Source, err = placeholders.Fill(container.Mounts[index].Source); err != nil {
			return plan, err
		}
	}
	plan.Container = &container
	return plan, nil
}

func fillAll(texts []string, placeholders Placeholders) ([]string, error) {
	if texts == nil {
		return nil, nil
	}
	filled := make([]string, len(texts))
	for index, text := range texts {
		value, err := placeholders.Fill(text)
		if err != nil {
			return nil, err
		}
		filled[index] = value
	}
	return filled, nil
}
