package mcprelay

import (
	"context"
	"fmt"
	"io"
	"os"
	"strings"
	"time"

	"journal-runner/client"
	"journal-runner/hookadapter"
)

// Main runs the journal's MCP server on stdio for a started driver, with the start's grant from the environment:
// each frame goes to the journal as one signed call and each answer back as one line. Given journal-hook's arguments,
// it also answers the driver's mcp_tool hooks on its hook tool. It answers the exit code.
func Main(arguments []string, input io.Reader, output io.Writer, errors io.Writer) int {
	grant, granted := client.StartGrantFrom(os.LookupEnv)
	if !granted {
		fmt.Fprintln(errors, "journal-mcp: this session holds no start grant, so the journal cannot be asked")
		return 1
	}
	if len(arguments) != 0 && len(arguments) != len(hookadapter.Arguments) {
		fmt.Fprintln(errors, "usage: journal-mcp [<"+strings.Join(hookadapter.Arguments, "> <")+">]")
		return 2
	}

	relay := Relay{Send: sendWith(grant), Output: output, Errors: errors}
	if len(arguments) == len(hookadapter.Arguments) {
		relay.Hook = hooksOf(grant, arguments[0], arguments[1])
	}
	relay.Run(context.Background(), input)
	return 0
}

// sendWith sends a frame to the journal's MCP address, signed as the start's agent.
func sendWith(grant client.StartGrant) Sender {
	return func(ctx context.Context, body []byte, issuedAt time.Time, headers map[string]string) (Answer, error) {
		answer, err := grant.PostAsAgent(ctx, Path, body, issuedAt.Unix(), headers)

		return Answer{Status: answer.Status, Body: answer.Body}, err
	}
}

// hooksOf answers each hook call as journal-hook does in a session container, with a fresh adapter each time, so each
// call reaches the journal as its own.
func hooksOf(grant client.StartGrant, driver string, repliesFile string) HookAnswerer {
	return func(native []byte) hookadapter.Reply {
		return hookadapter.InContainer(grant, driver, repliesFile).Answer(native)
	}
}
