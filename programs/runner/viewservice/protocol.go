// Package viewservice serves worktree writers' scoped Git views from inside the agent daemon's namespaces, where the
// daemon's bind mounts find them, and answers the trusted host over a Unix socket only the host and the daemon share.
package viewservice

import (
	"bufio"
	"encoding/json"
	"errors"
	"fmt"
	"net"
	"time"
)

// The operations the service answers.
const (
	opReady   = "ready"
	opServe   = "serve"
	opRelease = "release"
	opList    = "list"
)

// ServeRequest names a writer's checkout as the journal granted it: its source (a daemon volume or a bind root), its
// reservation, branch and checkout in the source, the folder the writer's container mounts it at, and the folder the
// view is mounted at there. The service derives every path of its own from the source and the reservation.
type ServeRequest struct {
	Container   string `json:"container"`
	Volume      string `json:"volume,omitempty"`
	BindRoot    string `json:"bind_root,omitempty"`
	Reservation string `json:"reservation"`
	Branch      string `json:"branch"`
	Checkout    string `json:"checkout"`
	Target      string `json:"target"`
	Backlink    string `json:"backlink"`
}

// ServedView is where the daemon finds a served view and the pointer file the writer's checkout .git is laid over
// with, which names the view's folder in the writer's container.
type ServedView struct {
	MountPoint  string `json:"mount_point"`
	PointerFile string `json:"pointer_file"`
}

// request is one line the host sends.
type request struct {
	Op        string        `json:"op"`
	Container string        `json:"container,omitempty"`
	Serve     *ServeRequest `json:"serve,omitempty"`
}

// answer is the one line the service sends back: the mount point a served view is at, the containers it serves, or
// why it refused.
type answer struct {
	Served     *ServedView `json:"served,omitempty"`
	Containers []string    `json:"containers,omitempty"`
	Refusal    string      `json:"refusal,omitempty"`
}

// Client asks the service over its socket.
type Client struct {
	Socket  string
	Timeout time.Duration
}

// ErrUnreachable is a service that does not answer: the daemon serves no views, so no writer works in a worktree.
var ErrUnreachable = errors.New("the view service does not answer")

// Ready answers whether the service runs in the daemon's namespaces and can serve views there.
func (client Client) Ready() error {
	_, err := client.ask(request{Op: opReady})
	return err
}

// Serve mounts a view of the checkout for the container and answers where the daemon finds it.
func (client Client) Serve(serve ServeRequest) (ServedView, error) {
	answered, err := client.ask(request{Op: opServe, Serve: &serve})
	if err != nil {
		return ServedView{}, err
	}
	if answered.Served == nil {
		return ServedView{}, errors.New("the view service served no view")
	}
	return *answered.Served, nil
}

// Release unmounts the container's view; a container with none is released already.
func (client Client) Release(container string) error {
	_, err := client.ask(request{Op: opRelease, Container: container})
	return err
}

// List answers the containers whose views the service serves, for the host to reconcile after its restart.
func (client Client) List() ([]string, error) {
	answered, err := client.ask(request{Op: opList})
	if err != nil {
		return nil, err
	}
	return answered.Containers, nil
}

func (client Client) ask(asked request) (answer, error) {
	timeout := client.Timeout
	if timeout == 0 {
		timeout = 30 * time.Second
	}
	connection, err := net.DialTimeout("unix", client.Socket, timeout)
	if err != nil {
		return answer{}, fmt.Errorf("%w: %v", ErrUnreachable, err)
	}
	defer connection.Close()
	_ = connection.SetDeadline(time.Now().Add(timeout))
	line, err := json.Marshal(asked)
	if err != nil {
		return answer{}, err
	}
	if _, err := connection.Write(append(line, '\n')); err != nil {
		return answer{}, fmt.Errorf("%w: %v", ErrUnreachable, err)
	}
	reply, err := bufio.NewReader(connection).ReadBytes('\n')
	if err != nil {
		return answer{}, fmt.Errorf("%w: %v", ErrUnreachable, err)
	}
	var answered answer
	if err := json.Unmarshal(reply, &answered); err != nil {
		return answer{}, err
	}
	if answered.Refusal != "" {
		return answer{}, errors.New(answered.Refusal)
	}
	return answered, nil
}
