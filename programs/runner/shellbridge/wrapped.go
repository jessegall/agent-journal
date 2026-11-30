package shellbridge

import (
	"regexp"
	"strings"
)

// claudeCodeWrapper is how Claude Code hands its shell a Bash tool call: shell set-up steps, then the command as the
// argument of eval with no input, then the physical working folder written to a file it reads back.
var claudeCodeWrapper = regexp.MustCompile(`(?s)^.*? && eval (.+) < /dev/null && pwd -P >\| (\S+)$`)

// Wrapped is a command a driver wrapped around the line its tool call asked for, with the file the driver reads the
// working folder back from; a command no driver wrapped is its own line, with no folder file.
type Wrapped struct {
	Line       string
	FolderFile string
}

// Unwrap finds the line a tool call asked for inside the command the driver handed its shell, so the bridge claims
// exactly what the journal admitted.
func Unwrap(command string) Wrapped {
	found := claudeCodeWrapper.FindStringSubmatch(command)
	if found == nil {
		return Wrapped{Line: command}
	}
	line, isWhole := unquoted(found[1])
	if !isWhole {
		return Wrapped{Line: command}
	}
	return Wrapped{Line: line, FolderFile: found[2]}
}

// unquoted reads one shell word as eval receives it: single-quoted parts kept as they are, double-quoted parts with
// only their own escapes undone, backslash-escaped characters and bare characters outside quotes taken literally; a
// word with an unclosed quote is not whole.
func unquoted(word string) (string, bool) {
	var line strings.Builder
	for index := 0; index < len(word); index++ {
		character := word[index]
		switch character {
		case '\'':
			closing := strings.IndexByte(word[index+1:], '\'')
			if closing < 0 {
				return "", false
			}
			line.WriteString(word[index+1 : index+1+closing])
			index += closing + 1
		case '"':
			end, isClosed := doubleQuoted(word, index+1, &line)
			if !isClosed {
				return "", false
			}
			index = end
		case '\\':
			if index+1 < len(word) {
				index++
				line.WriteByte(word[index])
			}
		default:
			line.WriteByte(character)
		}
	}
	return line.String(), true
}

// doubleQuoted reads a double-quoted part from just after its opening quote into the line, as the shell does: a
// backslash escapes only $, `, ", \ and a newline and stays itself before anything else. It answers the index of the
// closing quote, or that there is none.
func doubleQuoted(word string, start int, line *strings.Builder) (int, bool) {
	for index := start; index < len(word); index++ {
		character := word[index]
		switch {
		case character == '"':
			return index, true
		case character == '\\' && index+1 < len(word) && strings.IndexByte("$`\"\\\n", word[index+1]) >= 0:
			index++
			line.WriteByte(word[index])
		default:
			line.WriteByte(character)
		}
	}
	return len(word), false
}
