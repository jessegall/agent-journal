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

// preparedVolume lays out a volume as workspace-worktree.sh leaves it for env1/agent1: the source's Git folder with
// the checkout's record and index, the checkout with its .git file, and the receipt.
func preparedVolume(t *testing.T, volumes string) {
	t.Helper()
	data := filepath.Join(volumes, "acme-ws", "_data")
	record := filepath.Join(data, ".git", "worktrees", "agent1")
	checkout := filepath.Join(data, ".journal", "worktrees", "env1", "agent1")
	for _, folder := range []string{record, checkout} {
		if err := os.MkdirAll(folder, 0o755); err != nil {
			t.Fatal(err)
		}
	}
	files := map[string]string{
		filepath.Join(record, "index"):  "staged",
		filepath.Join(checkout, ".git"): "gitdir: /workspace/.git/worktrees/agent1\n",
		checkout + ".receipt":           "owner=agent1\nbranch=journal/env1/agent1\ncheckout=/workspace/.journal/worktrees/env1/agent1\nbase=abc\nstate=ready\n",
	}
	for path, content := range files {
		if err := os.WriteFile(path, []byte(content), 0o600); err != nil {
			t.Fatal(err)
		}
	}
}

// TestTheServiceServesAVerifiedCheckoutAndRefusesWhatItsPreparationDidNotMake asks the service over its socket: the
// prepared checkout gets its view, its index taken once and a pointer naming the view's folder; a second view, another
// reservation, a foreign receipt and two sources are refused; release ends the view; a closed socket is unreachable.
func TestTheServiceServesAVerifiedCheckoutAndRefusesWhatItsPreparationDidNotMake(t *testing.T) {
	root := t.TempDir()
	volumes := filepath.Join(root, "volumes")
	preparedVolume(t, volumes)
	socket := filepath.Join(os.TempDir(), "views-"+filepath.Base(root)+".sock")
	var unmounted []string
	var built []string
	service := &Service{
		Root:        filepath.Join(root, "views"),
		VolumesRoot: volumes,
		StateRoot:   filepath.Join(root, "state"),
		Build: func(_ context.Context, gitDir, branch, checkout, _ string) (gitview.View, error) {
			built = append(built, gitDir, branch, checkout)
			return gitview.View{Branch: branch, Checkout: checkout}, nil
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
		Container: "acme-s1", Volume: "acme-ws", Reservation: "env1/agent1", Branch: "refs/heads/journal/env1/agent1",
		Checkout: ".journal/worktrees/env1/agent1", Target: "/projects/main", Backlink: "/run/journal-gitviews/main",
	}

	served, err := client.Serve(checkout)
	if err != nil || served.MountPoint != filepath.Join(root, "views", "acme-s1", "view") {
		t.Fatalf("the view was served as %+v, %v", served, err)
	}
	if pointer, _ := os.ReadFile(served.PointerFile); string(pointer) != "gitdir: /run/journal-gitviews/main\n" {
		t.Fatalf("the pointer reads %q", pointer)
	}
	stateIndex := filepath.Join(root, "state", "volume-acme-ws", "env1", "agent1", "index")
	if index, _ := os.ReadFile(stateIndex); string(index) != "staged" {
		t.Fatalf("the view's index reads %q, want the checkout's own", index)
	}
	if len(built) != 3 || built[0] != filepath.Join(volumes, "acme-ws", "_data", ".git") || built[2] != "/projects/main" {
		t.Fatalf("the view was built from %v", built)
	}
	if _, err := client.Serve(checkout); err == nil {
		t.Fatal("a second view of one container was served")
	}
	refused := map[string]ServeRequest{}
	other := checkout
	other.Container, other.Reservation = "acme-s2", "env1/agent2"
	refused["another reservation's branch"] = other
	sources := checkout
	sources.Container, sources.BindRoot = "acme-s3", "/srv/journal/workspaces/main"
	refused["two sources"] = sources
	path := checkout
	path.Container, path.Volume = "acme-s4", "../acme-ws"
	refused["a volume that is a path"] = path
	for why, asked := range refused {
		if _, err := client.Serve(asked); err == nil {
			t.Fatalf("%s was served", why)
		}
	}
	foreign := filepath.Join(volumes, "acme-ws", "_data", ".journal", "worktrees", "env1", "agent1.receipt")
	if err := os.WriteFile(foreign, []byte("owner=agent9\nbranch=journal/env1/agent1\n"), 0o600); err != nil {
		t.Fatal(err)
	}
	if err := client.Release("acme-s1"); err != nil || len(unmounted) != 1 {
		t.Fatalf("the view was released %v times, %v", len(unmounted), err)
	}
	if _, err := client.Serve(checkout); err == nil {
		t.Fatal("a checkout with a foreign receipt was served")
	}
	_ = listener.Close()
	if err := client.Ready(); !errors.Is(err, ErrUnreachable) {
		t.Fatalf("a closed service answered %v, want unreachable", err)
	}
}
