package hostapi

import (
	"crypto/sha256"
	"encoding/base64"
	"encoding/hex"
	"regexp"
)

var placeholderPattern = regexp.MustCompile(`\{([a-z][a-z0-9]*):([^{}]*)\}`)

// Placeholders are the only names the host fills into an instruction's text: folders it wrote itself and names on the
// installer's list.
type Placeholders struct {
	Folders   map[string]string
	HostNames map[string]string
}

// Fill replaces each {folder:<name>} and {host:<NAME>} in the text, and each {sha256:<base64 text>} with the hex digest
// of that text once its own placeholders are filled; any other placeholder, or a name the host does not hold, refuses
// the instruction as unsafe.
func (placeholders Placeholders) Fill(text string) (string, error) {
	var refusal error
	filled := placeholderPattern.ReplaceAllStringFunc(text, func(placeholder string) string {
		parts := placeholderPattern.FindStringSubmatch(placeholder)
		value, found := placeholders.valueOf(parts[1], parts[2])
		if !found && refusal == nil {
			refusal = RefusalError{Refusal: Unsafe, Reason: "the instruction names an unknown placeholder " + placeholder}
		}
		return value
	})
	if refusal != nil {
		return "", refusal
	}
	return filled, nil
}

func (placeholders Placeholders) valueOf(kind, name string) (string, bool) {
	switch kind {
	case "folder":
		value, found := placeholders.Folders[name]
		return value, found
	case "host":
		value, found := placeholders.HostNames[name]
		return value, found
	case "sha256":
		return placeholders.digestOf(name)
	}
	return "", false
}

// digestOf is the hex SHA-256 of the base64 text once its placeholders are filled, so a program that trusts a file by
// its digest trusts the text the host wrote.
func (placeholders Placeholders) digestOf(encoded string) (string, bool) {
	text, err := base64.StdEncoding.DecodeString(encoded)
	if err != nil {
		return "", false
	}
	filled, err := placeholders.Fill(string(text))
	if err != nil {
		return "", false
	}
	digest := sha256.Sum256([]byte(filled))
	return hex.EncodeToString(digest[:]), true
}
