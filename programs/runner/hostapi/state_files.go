package hostapi

import (
	"bytes"
	"encoding/json"
	"errors"
	"os"
	"path/filepath"
	"strings"

	"journal-runner/device"
)

// workFolderToken in a state file's fields stands for the folder the process starts in, which only the host knows.
const workFolderToken = "{workdir}"

// MergeStateFiles merges each state file's fields into the JSON object at its path, the work folder put in for its
// token, before the program runs: a field the plan names takes its value, an object is merged field by field, and
// every other field of the file stays as it was. A file not made yet is made, private to the user.
func MergeStateFiles(files []StateFile, workFolder string) error {
	for _, file := range files {
		if !filepath.IsAbs(file.File) || filepath.Clean(file.File) != file.File {
			return RefusalError{Refusal: Unsafe, Reason: "the state file " + file.File + " is not a clean full path"}
		}
		var fields map[string]any
		if err := json.Unmarshal([]byte(file.Fields), &fields); err != nil {
			return RefusalError{Refusal: Unsafe, Reason: "the fields of the state file " + file.File + " are no JSON object"}
		}
		state, err := readStateFile(file.File)
		if err != nil {
			return err
		}
		mergeFields(state, withWorkFolder(fields, workFolder).(map[string]any))
		content, err := json.Marshal(state)
		if err != nil {
			return err
		}
		if err := device.WritePrivateFile(file.File, content); err != nil {
			return err
		}
	}
	return nil
}

// readStateFile is the JSON object in the file, or an empty one when the file is not made yet.
func readStateFile(path string) (map[string]any, error) {
	content, err := os.ReadFile(path)
	if errors.Is(err, os.ErrNotExist) {
		return map[string]any{}, nil
	}
	if err != nil {
		return nil, err
	}
	// Numbers are read as written, so a field the plan does not name is written back exactly as it was.
	decoder := json.NewDecoder(bytes.NewReader(content))
	decoder.UseNumber()
	var state map[string]any
	if err := decoder.Decode(&state); err != nil {
		return nil, err
	}
	if state == nil {
		return nil, RefusalError{Refusal: Unsafe, Reason: "the state file " + path + " holds no JSON object"}
	}
	return state, nil
}

// mergeFields sets each field into the state, merging an object into the object the state already holds there.
func mergeFields(state, fields map[string]any) {
	for name, value := range fields {
		held, heldIsObject := state[name].(map[string]any)
		given, givenIsObject := value.(map[string]any)
		if heldIsObject && givenIsObject {
			mergeFields(held, given)
			continue
		}
		state[name] = value
	}
}

// withWorkFolder is the value with the work folder token in each of its names and texts replaced by the folder.
func withWorkFolder(value any, workFolder string) any {
	switch typed := value.(type) {
	case map[string]any:
		replaced := make(map[string]any, len(typed))
		for name, field := range typed {
			replaced[strings.ReplaceAll(name, workFolderToken, workFolder)] = withWorkFolder(field, workFolder)
		}
		return replaced
	case []any:
		replaced := make([]any, len(typed))
		for index, item := range typed {
			replaced[index] = withWorkFolder(item, workFolder)
		}
		return replaced
	case string:
		return strings.ReplaceAll(typed, workFolderToken, workFolder)
	}
	return value
}
