// Command journal-runworker is the container's run custodian: under its own user it owns each admitted run from its
// start to its end on a private socket, so a run outlives the tool call that started it. It is installed switched off:
// nothing starts it until the container's supervised path is switched on.
package main

import (
	"fmt"
	"os"

	"journal-runner/localsocket"
	"journal-runner/runworker"
)

func main() {
	os.Exit(run(os.Args[1:]))
}

func run(arguments []string) int {
	if len(arguments) != 1 {
		fmt.Fprintln(os.Stderr, "usage: journal-runworker <socket>")
		return 2
	}
	listener, err := localsocket.Listen(arguments[0])
	if err != nil {
		fmt.Fprintln(os.Stderr, "journal-runworker:", err)
		return 1
	}
	defer listener.Close()
	if err := runworker.New().Serve(listener); err != nil {
		fmt.Fprintln(os.Stderr, "journal-runworker:", err)
		return 1
	}
	return 0
}
