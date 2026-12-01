//go:build !linux

package main

import "errors"

// viewService refuses outside Linux: views are served only inside the agent daemon's Linux container.
func viewService([]string) error {
	return errors.New("the view service runs only inside the agent daemon's Linux container")
}
