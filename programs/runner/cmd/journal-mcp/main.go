// Command journal-mcp is the MCP server a started driver runs on stdio in a session container: it passes each frame
// to the journal as one signed call with the start's grant, and each answer back as one line. Given journal-hook's
// arguments, it also answers the driver's mcp_tool hooks on its hook tool, as journal-hook answers command hooks.
package main

import (
	"os"

	"journal-runner/mcprelay"
)

func main() {
	os.Exit(mcprelay.Main(os.Args[1:], os.Stdin, os.Stdout, os.Stderr))
}
