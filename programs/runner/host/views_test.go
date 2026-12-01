package host

import (
	"path/filepath"
	"testing"

	"journal-runner/viewservice"
)

// TestTheViewServiceIsAskedBesideTheDaemonAndAnAbsentOneServesNoViews: the service's socket is in the daemon's own
// socket folder, a daemon reached another way has none, and a service that does not answer serves no views.
func TestTheViewServiceIsAskedBesideTheDaemonAndAnAbsentOneServesNoViews(t *testing.T) {
	if got := viewSocketBeside("unix:///run/agent-docker/docker.sock"); got != "/run/agent-docker/views.sock" {
		t.Fatalf("the view socket is %q", got)
	}
	if got := viewSocketBeside("tcp://daemon:2375"); got != "" {
		t.Fatalf("a daemon over TCP has the view socket %q", got)
	}
	absent := Containers{Views: viewservice.Client{Socket: filepath.Join(t.TempDir(), "views.sock")}}
	if absent.ViewsReady() || (Containers{}).ViewsReady() {
		t.Fatal("a service nobody runs serves views")
	}
}
