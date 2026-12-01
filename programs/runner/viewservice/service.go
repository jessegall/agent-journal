package viewservice

import (
	"bufio"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"net"
	"os"
	"path/filepath"
	"regexp"
	"sort"
	"strings"
	"sync"

	"journal-runner/gitview"
)

// plainContainer is a container name the service makes a folder of: one plain name, never a path.
var plainContainer = regexp.MustCompile(`^[A-Za-z0-9][A-Za-z0-9_.-]{0,127}$`)

// Unmounter ends one served view.
type Unmounter interface {
	Unmount() error
}

// Service serves views under its root, one per container, built only from folders under the roots it may serve.
type Service struct {
	// Root holds each container's mount point, a folder the daemon's bind mounts see.
	Root string
	// Roots are the folders a bind root must sit in, such as the operator's workspaces.
	Roots []string
	// VolumesRoot is the daemon's own folder of named volumes, each one's data under <name>/_data.
	VolumesRoot string
	// StateRoot holds each view's durable private state, kept across restarts of the writer's container.
	StateRoot string
	// Mount mounts a view at a mount point; the real one is gitview.Serve.
	Mount func(mountPoint string, view gitview.View) (Unmounter, error)
	// Build makes the view of a verified checkout for its container's folder; the real one opens the repository
	// and reserves its branch.
	Build func(ctx context.Context, gitDir, branch, checkout, stateFolder string) (gitview.View, error)
	// Ready answers whether the service can mount where the daemon looks.
	Ready func() error

	mutex  sync.Mutex
	served map[string]Unmounter
}

// Answer handles every connection until the listener closes, one request line and one answer line each.
func (service *Service) Answer(ctx context.Context, listener net.Listener) error {
	for {
		connection, err := listener.Accept()
		if err != nil {
			if errors.Is(err, net.ErrClosed) {
				return nil
			}
			return err
		}
		go service.answerOne(ctx, connection)
	}
}

func (service *Service) answerOne(ctx context.Context, connection net.Conn) {
	defer connection.Close()
	line, err := bufio.NewReader(connection).ReadBytes('\n')
	if err != nil {
		return
	}
	var asked request
	answered := answer{}
	if err := json.Unmarshal(line, &asked); err != nil {
		answered.Refusal = "the request is not one JSON line"
	} else {
		answered = service.handle(ctx, asked)
	}
	reply, _ := json.Marshal(answered)
	_, _ = connection.Write(append(reply, '\n'))
}

func (service *Service) handle(ctx context.Context, asked request) answer {
	switch asked.Op {
	case opReady:
		return refusalOf(service.Ready())
	case opServe:
		if asked.Serve == nil {
			return answer{Refusal: "a serve request names no checkout"}
		}
		served, err := service.serve(ctx, *asked.Serve)
		if err != nil {
			return answer{Refusal: err.Error()}
		}
		return answer{Served: &served}
	case opRelease:
		return refusalOf(service.release(asked.Container))
	case opList:
		return answer{Containers: service.list()}
	}
	return answer{Refusal: "the operation " + asked.Op + " is unknown"}
}

func (service *Service) serve(ctx context.Context, serve ServeRequest) (ServedView, error) {
	if !plainContainer.MatchString(serve.Container) {
		return ServedView{}, fmt.Errorf("the container name %q is not one plain name", serve.Container)
	}
	for _, folder := range []string{serve.Target, serve.Backlink} {
		if !filepath.IsAbs(folder) || filepath.Clean(folder) != folder {
			return ServedView{}, fmt.Errorf("the folder %q is not a clean absolute folder", folder)
		}
	}
	checkout, err := service.verify(serve)
	if err != nil {
		return ServedView{}, err
	}
	service.mutex.Lock()
	defer service.mutex.Unlock()
	if _, isServed := service.served[serve.Container]; isServed {
		return ServedView{}, fmt.Errorf("the container %s has a view already", serve.Container)
	}
	pointer, err := prepareState(checkout, serve.Backlink)
	if err != nil {
		return ServedView{}, err
	}
	view, err := service.Build(ctx, checkout.gitDir, serve.Branch, serve.Target, checkout.stateFolder)
	if err != nil {
		return ServedView{}, err
	}
	mountPoint := filepath.Join(service.Root, serve.Container, "view")
	if err := os.MkdirAll(mountPoint, 0o755); err != nil {
		return ServedView{}, err
	}
	mounted, err := service.Mount(mountPoint, view)
	if err != nil {
		_ = os.Remove(mountPoint)
		return ServedView{}, err
	}
	if service.served == nil {
		service.served = map[string]Unmounter{}
	}
	service.served[serve.Container] = mounted
	return ServedView{MountPoint: mountPoint, PointerFile: pointer}, nil
}

// prepareState makes the view's durable state folder, takes the checkout's index from its own record once so a
// resume keeps the writer's staged work, and writes the pointer file that names the view's folder.
func prepareState(checkout verifiedCheckout, backlink string) (string, error) {
	if err := os.MkdirAll(checkout.stateFolder, 0o700); err != nil {
		return "", err
	}
	index := filepath.Join(checkout.stateFolder, "index")
	if _, err := os.Lstat(index); errors.Is(err, os.ErrNotExist) {
		if original, err := os.ReadFile(filepath.Join(checkout.adminDir, "index")); err == nil {
			if err := os.WriteFile(index, original, 0o600); err != nil {
				return "", err
			}
		}
	}
	pointer := filepath.Join(checkout.stateFolder, "pointer")
	if err := os.WriteFile(pointer, []byte("gitdir: "+backlink+"\n"), 0o644); err != nil {
		return "", err
	}
	return pointer, nil
}

// assertServable refuses a folder that is not clean and absolute or lies outside every root the service may serve.
func (service *Service) assertServable(folder string) error {
	if !filepath.IsAbs(folder) || filepath.Clean(folder) != folder {
		return fmt.Errorf("the folder %q is not a clean absolute folder", folder)
	}
	for _, root := range service.Roots {
		if folder == root || strings.HasPrefix(folder, root+string(filepath.Separator)) {
			return nil
		}
	}
	return fmt.Errorf("the folder %s lies outside the folders the service serves", folder)
}

func (service *Service) release(container string) error {
	if !plainContainer.MatchString(container) {
		return fmt.Errorf("the container name %q is not one plain name", container)
	}
	service.mutex.Lock()
	defer service.mutex.Unlock()
	mounted, isServed := service.served[container]
	if !isServed {
		return nil
	}
	if err := mounted.Unmount(); err != nil {
		return err
	}
	delete(service.served, container)
	_ = os.RemoveAll(filepath.Join(service.Root, container))
	return nil
}

// ReleaseAll unmounts every view the service serves, as it stops.
func (service *Service) ReleaseAll() {
	for _, container := range service.list() {
		_ = service.release(container)
	}
}

func (service *Service) list() []string {
	service.mutex.Lock()
	defer service.mutex.Unlock()
	containers := make([]string, 0, len(service.served))
	for container := range service.served {
		containers = append(containers, container)
	}
	sort.Strings(containers)
	return containers
}

func refusalOf(err error) answer {
	if err != nil {
		return answer{Refusal: err.Error()}
	}
	return answer{}
}
