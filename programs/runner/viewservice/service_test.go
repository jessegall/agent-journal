package viewservice

import (
	"context"
	"errors"
	"net"
	"os"
	"path/filepath"
	"testing"

	"journal-runner/gitview"
)

type fakeMount struct{ unmounted *[]string }

func (mount fakeMount) Unmount() error {
	*mount.unmounted = append(*mount.unmounted, "unmounted")
	return nil
}

// TestTheServiceServesReleasesAndListsViewsAndRefusesWhatItMayNotServe asks the service over its socket: a checkout
// under its roots gets one view per container at its own mount point, a second view or a folder outside the roots is
// refused, release ends the view, and a socket nobody serves is unreachable.
func TestTheServiceServesReleasesAndListsViewsAndRefusesWhatItMayNotServe(t *testing.T) {
	root := t.TempDir()
	served := filepath.Join(root, "volumes")
	socket := filepath.Join(os.TempDir(), "views-"+filepath.Base(root)+".sock")
	var unmounted []string
	service := &Service{
		Root:  filepath.Join(root, "views"),
		Roots: []string{served},
		Build: func(_ context.Context, serve ServeRequest) (gitview.View, error) {
			return gitview.View{Branch: serve.Branch, Checkout: serve.Checkout}, nil
		},
		Mount: func(string, gitview.View) (Unmounter, error) { return fakeMount{unmounted: &unmounted}, nil },
		Ready: func() error { return nil },
	}
	listener, err := net.Listen("unix", socket)
	if err != nil {
		t.Fatal(err)
	}
	defer os.Remove(socket)
	go func() { _ = service.Answer(context.Background(), listener) }()
	client := Client{Socket: socket}
	checkout := ServeRequest{
		Container: "acme-s1", GitDir: served + "/project/.git", Branch: "refs/heads/journal/1/2",
		Checkout: "/projects/main", StateFolder: served + "/state/s1",
	}

	if err := client.Ready(); err != nil {
		t.Fatalf("the service is not ready: %v", err)
	}
	mountPoint, err := client.Serve(checkout)
	if err != nil || mountPoint != filepath.Join(root, "views", "acme-s1", "view") {
		t.Fatalf("the view was served at %q, %v", mountPoint, err)
	}
	if _, err := client.Serve(checkout); err == nil {
		t.Fatal("a second view of one container was served")
	}
	outside := checkout
	outside.Container, outside.GitDir = "acme-s2", "/etc/.git"
	if _, err := client.Serve(outside); err == nil {
		t.Fatal("a Git folder outside the served folders was served")
	}
	if containers, err := client.List(); err != nil || len(containers) != 1 || containers[0] != "acme-s1" {
		t.Fatalf("the service lists %v, %v", containers, err)
	}
	if err := client.Release("acme-s1"); err != nil || len(unmounted) != 1 {
		t.Fatalf("the view was released %v times, %v", len(unmounted), err)
	}
	if containers, _ := client.List(); len(containers) != 0 {
		t.Fatalf("a released view is still listed: %v", containers)
	}
	_ = listener.Close()
	if err := client.Ready(); !errors.Is(err, ErrUnreachable) {
		t.Fatalf("a closed service answered %v, want unreachable", err)
	}
}
