//go:build linux

package main

import (
	"context"
	"flag"
	"net"
	"os"
	"os/signal"
	"strings"
	"syscall"

	"journal-runner/viewservice"
)

// viewService serves worktree writers' scoped Git views from inside the agent daemon's container, on a socket only the
// trusted host shares: journal-runner view-service --socket <path> --root <folder> --roots <folders> --group <id>;
// with --check it only asks the running service whether it can serve.
func viewService(arguments []string) error {
	flags := flag.NewFlagSet("view-service", flag.ContinueOnError)
	socket := flags.String("socket", "/run/agent-docker/views.sock", "the socket the trusted host asks on")
	root := flags.String("root", "/srv/journal/views", "the folder each container's view is mounted in")
	roots := flags.String("roots", "", "the folders, comma separated, a served bind root must sit in")
	volumes := flags.String("volumes", "/var/lib/docker/volumes", "the daemon's folder of named volumes")
	state := flags.String("state", "/srv/journal/view-state", "the folder each view keeps its durable state in")
	group := flags.Int("group", 0, "the group that may use the socket, the Docker socket's own")
	check := flags.Bool("check", false, "ask the running service whether it can serve views, and serve none")
	if err := flags.Parse(arguments); err != nil {
		return err
	}
	if *check {
		return viewservice.Client{Socket: *socket}.Ready()
	}
	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()
	_ = os.Remove(*socket)
	listener, err := net.Listen("unix", *socket)
	if err != nil {
		return err
	}
	if err := os.Chmod(*socket, 0o660); err != nil {
		return err
	}
	if err := os.Chown(*socket, -1, *group); err != nil {
		return err
	}
	go func() {
		<-ctx.Done()
		_ = listener.Close()
	}()
	service := viewservice.NewService(*root, splitList(strings.TrimSpace(*roots)), *volumes, *state)
	defer service.ReleaseAll()
	return service.Answer(ctx, listener)
}
