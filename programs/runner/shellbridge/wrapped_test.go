package shellbridge

import "testing"

// The set-up Claude Code 2.1.332 put before each Bash tool call, recorded from its own shell call.
const claudeCodeSetUp = `\builtin shopt -u extglob 2>/dev/null || true && { \builtin unalias -- 'which'; \builtin unset -f -- 'which'; } >/dev/null 2>&1 || true && { \builtin unalias -- 'unsetenv'; \builtin unset -f -- 'unsetenv'; } >/dev/null 2>&1 || true`

func TestAClaudeCodeToolCallIsUnwrappedToItsLineAndFolderFile(t *testing.T) {
	cases := map[string]Wrapped{
		claudeCodeSetUp + ` && eval ls < /dev/null && pwd -P >| /tmp/claude-64af-cwd`: {
			Line: "ls", FolderFile: "/tmp/claude-64af-cwd",
		},
		claudeCodeSetUp + ` && eval 'git log --format='\''%h %s'\'' | head -3' < /dev/null && pwd -P >| /tmp/claude-1-cwd`: {
			Line: "git log --format='%h %s' | head -3", FolderFile: "/tmp/claude-1-cwd",
		},
		// A line with both quote characters is double-quoted, its backslashes and double quotes escaped.
		claudeCodeSetUp + ` && eval "mkdir -p /tmp/hello-src && printf 'package main\\n\\nimport \"fmt\"\\n' > /tmp/hello-src/main.go && cd /tmp/hello-src && cat main.go" < /dev/null && pwd -P >| /tmp/claude-2-cwd`: {
			Line:       `mkdir -p /tmp/hello-src && printf 'package main\n\nimport "fmt"\n' > /tmp/hello-src/main.go && cd /tmp/hello-src && cat main.go`,
			FolderFile: "/tmp/claude-2-cwd",
		},
		"ls -la": {Line: "ls -la"},
	}
	for command, want := range cases {
		if got := Unwrap(command); got != want {
			t.Fatalf("Unwrap(%q) = %+v, want %+v", command, got, want)
		}
	}
}
