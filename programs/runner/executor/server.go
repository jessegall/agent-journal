package executor

import (
	"errors"
	"io"
	"net"
	"os"
	"os/exec"
	"path/filepath"
	"regexp"
	"strings"
	"sync"
	"syscall"
	"time"

	"github.com/creack/pty"
)

// stopGrace is how long a request's process group has after it is told to stop before it is killed.
const stopGrace = 5 * time.Second

// signals are the signals a peer may send to its command's process group, by name.
var signals = map[string]syscall.Signal{
	"INT": syscall.SIGINT, "TERM": syscall.SIGTERM, "HUP": syscall.SIGHUP, "QUIT": syscall.SIGQUIT,
	"KILL": syscall.SIGKILL, "WINCH": syscall.SIGWINCH,
}

// Server runs each request of the allowed user, an admitted part's fixed argv, in a folder of the workspace, with a fixed
// environment and only its standard streams, in a process group of its own.
type Server struct {
	AllowedUID int
	Workspace  string
	Home       string
	// peerUID reads the connected user; the kernel's peer credentials unless a test sets it.
	peerUID func(*net.UnixConn) (int, error)
	// parts counts the parts running, so the executor drains before it ends.
	parts *parts
}

// NewServer is the executor of the tools user: it serves uid 10001 alone, in the project folders under /projects, with
// HOME the tools home.
func NewServer() Server {
	return Server{AllowedUID: 10001, Workspace: "/projects", Home: "/home/journal-tools",
		peerUID: connectedUID, parts: &parts{}}
}

// Serve answers each connection of the listener until it closes. Files the commands make stay group-writable.
func (server Server) Serve(listener *net.UnixListener) error {
	syscall.Umask(0o007)
	for {
		conn, err := listener.AcceptUnix()
		if err != nil {
			return err
		}

		go server.serve(conn)
	}
}

// serve runs one connection's request, or refuses it with a reason and starts nothing.
func (server Server) serve(conn *net.UnixConn) {
	defer conn.Close()
	peer := &peerConn{conn: conn}

	uid, err := server.peerUID(conn)
	if err != nil || uid != server.AllowedUID {
		peer.refuse("only the program's user may run commands")
		return
	}

	request, err := ReadFrame(conn)
	if err != nil || request.Type != FrameRequest || len(request.Argv) == 0 {
		peer.refuse("the first frame is not a command request")
		return
	}

	folder, err := server.workingFolder(request.Cwd)
	if err != nil {
		peer.refuse(err.Error())
		return
	}

	server.run(peer, conn, request, folder)
}

// workingFolder is the request's folder with its links followed, refused unless it lies in the workspace.
func (server Server) workingFolder(cwd string) (string, error) {
	workspace, err := filepath.EvalSymlinks(server.Workspace)
	if err != nil {
		return "", errors.New("the workspace is missing")
	}

	folder, err := filepath.EvalSymlinks(cwd)
	if err != nil || !filepath.IsAbs(cwd) {
		return "", errors.New("the working folder does not exist")
	}

	if folder != workspace && !strings.HasPrefix(folder, workspace+string(filepath.Separator)) {
		return "", errors.New("the working folder is outside the workspace")
	}

	return folder, nil
}

// environment is the fixed environment every command gets; nothing of the peer's is passed on.
func (server Server) environment(tty bool, set []string) []string {
	environment := []string{"PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin",
		"HOME=" + server.Home, "LANG=C.UTF-8"}
	if tty {
		environment = append(environment, "TERM=xterm-256color")
	}

	// A variable the line set comes last, so it wins over the fixed one of its name, as a shell's assignment does.
	for _, assignment := range set {
		if variableAssignment.MatchString(assignment) {
			environment = append(environment, assignment)
		}
	}

	return environment
}

// variableAssignment is one NAME=VALUE with a name a shell accepts.
var variableAssignment = regexp.MustCompile(`^[A-Za-z_][A-Za-z0-9_]*=`)

// run starts the command, streams it both ways and answers its exit; a peer that leaves stops the whole group.
func (server Server) run(peer *peerConn, conn *net.UnixConn, request Frame, folder string) {
	server.parts.started()
	defer server.parts.finished()
	command := exec.Command(request.Argv[0], request.Argv[1:]...)
	command.Dir = folder
	command.Env = server.environment(request.Tty, request.Env)
	command.WaitDelay = time.Second

	// The refusal names why, such as a redirect into a read-only project, so the agent can tell the user.
	input, streams, err := server.start(command, request, peer)
	if err != nil {
		peer.refuse("the command could not start: " + err.Error())
		return
	}

	group := command.Process.Pid
	finished := make(chan struct{})
	go func() {
		peer.follow(conn, input, group, finished)
	}()

	// The process is waited for without command.Wait, which closes the output pipes the moment it exits: its last
	// output would be lost unread. The group ends, the output is read to its end, and only then the exit goes out.
	state, waitErr := command.Process.Wait()
	command.ProcessState = state
	close(finished)
	_ = syscall.Kill(-group, syscall.SIGKILL)
	streams.Wait()
	if peer.terminal != nil {
		_ = peer.terminal.Close()
	}

	peer.send(exitFrame(command, waitErr))
}

// start starts the command on a terminal of its own size, or on pipes, as its own process group, and answers where
// its input goes and the copying of its output.
func (server Server) start(command *exec.Cmd, request Frame, peer *peerConn) (io.WriteCloser, *sync.WaitGroup, error) {
	streams := &sync.WaitGroup{}
	if request.Tty {
		terminal, err := pty.StartWithSize(command, &pty.Winsize{Rows: request.Rows, Cols: request.Cols})
		if err != nil {
			return nil, nil, err
		}

		peer.terminal = terminal
		streams.Go(func() { peer.copyOut(FrameStdout, terminal) })

		return terminal, streams, nil
	}

	command.SysProcAttr = &syscall.SysProcAttr{Setpgid: true}
	files, err := openRedirects(command.Dir, request.Redirects)
	if err != nil {
		return nil, nil, err
	}
	defer closeFiles(files)

	input, err := pipedOrFile(files[0], command.StdinPipe, func(file *os.File) { command.Stdin = file })
	if err != nil {
		return nil, nil, err
	}
	stdout, err := outputOrFile(files[1], command.StdoutPipe, func(file *os.File) { command.Stdout = file })
	if err != nil {
		return nil, nil, err
	}
	stderr, err := outputOrFile(files[2], command.StderrPipe, func(file *os.File) { command.Stderr = file })
	if err != nil {
		return nil, nil, err
	}

	if err := command.Start(); err != nil {
		return nil, nil, err
	}

	if stdout != nil {
		streams.Go(func() { peer.copyOut(FrameStdout, stdout) })
	}
	if stderr != nil {
		streams.Go(func() { peer.copyOut(FrameStderr, stderr) })
	}

	return input, streams, nil
}

// ErrRedirectRefused is a redirect of another descriptor than 0, 1 or 2, or of an unknown mode.
var ErrRedirectRefused = errors.New("the redirect is refused")

// openRedirects opens each redirect's file in the container, a relative path inside the working folder, by descriptor.
func openRedirects(folder string, redirects []Redirect) (map[int]*os.File, error) {
	files := map[int]*os.File{}
	for _, redirect := range redirects {
		flags, isKnown := redirectFlags[redirect.Mode]
		if !isKnown || redirect.Descriptor < 0 || redirect.Descriptor > 2 {
			closeFiles(files)
			return nil, ErrRedirectRefused
		}
		path := redirect.Path
		if !filepath.IsAbs(path) {
			path = filepath.Join(folder, path)
		}
		file, err := os.OpenFile(path, flags, 0o660)
		if err != nil {
			closeFiles(files)
			return nil, err
		}
		files[redirect.Descriptor] = file
	}
	return files, nil
}

// redirectFlags are how each mode opens its file: read, write emptied first, or append.
var redirectFlags = map[string]int{
	"read":   os.O_RDONLY,
	"write":  os.O_WRONLY | os.O_CREATE | os.O_TRUNC,
	"append": os.O_WRONLY | os.O_CREATE | os.O_APPEND,
}

func closeFiles(files map[int]*os.File) {
	for _, file := range files {
		_ = file.Close()
	}
}

// pipedOrFile is the command's input pipe, or none when the input comes from a file; a file input takes no frames.
func pipedOrFile(file *os.File, pipe func() (io.WriteCloser, error), useFile func(*os.File)) (io.WriteCloser, error) {
	if file == nil {
		return pipe()
	}
	useFile(file)
	return discardInput{}, nil
}

// outputOrFile is the command's output pipe, or none when the output goes to a file.
func outputOrFile(file *os.File, pipe func() (io.ReadCloser, error), useFile func(*os.File)) (io.ReadCloser, error) {
	if file == nil {
		return pipe()
	}
	useFile(file)
	return nil, nil
}

// discardInput takes the frames a peer sends to a command whose input is a file.
type discardInput struct{}

func (discardInput) Write(piece []byte) (int, error) { return len(piece), nil }
func (discardInput) Close() error                    { return nil }

// exitFrame is the command's exit code, or the signal that ended it.
func exitFrame(command *exec.Cmd, waitErr error) Frame {
	if command.ProcessState == nil {
		return Frame{Type: FrameExit, Code: -1, Reason: waitErr.Error()}
	}

	status, _ := command.ProcessState.Sys().(syscall.WaitStatus)
	if status.Signaled() {
		return Frame{Type: FrameExit, Code: -1, Signal: signalName(status.Signal())}
	}

	return Frame{Type: FrameExit, Code: command.ProcessState.ExitCode()}
}

// signalName is the short name a signal frame uses for the signal.
func signalName(signal syscall.Signal) string {
	for name, known := range signals {
		if known == signal {
			return name
		}
	}

	return signal.String()
}

// peerConn writes frames to the peer from every stream, one frame at a time.
type peerConn struct {
	conn     *net.UnixConn
	lock     sync.Mutex
	terminal *os.File
}

func (peer *peerConn) send(frame Frame) {
	peer.lock.Lock()
	defer peer.lock.Unlock()
	_ = WriteFrame(peer.conn, frame)
}

func (peer *peerConn) refuse(reason string) {
	peer.send(Frame{Type: FrameRefused, Reason: reason})
}

// copyOut sends what the stream prints as frames of its type until it ends.
func (peer *peerConn) copyOut(frameType string, stream io.Reader) {
	buffer := make([]byte, 32*1024)
	for {
		read, err := stream.Read(buffer)
		if read > 0 {
			peer.send(Frame{Type: frameType, Data: append([]byte(nil), buffer[:read]...)})
		}
		if err != nil {
			return
		}
	}
}

// follow passes the peer's input, resizes and signals to the command until it ends; when the peer leaves first, the
// whole group is told to stop and killed after the grace.
func (peer *peerConn) follow(conn *net.UnixConn, input io.WriteCloser, group int, finished <-chan struct{}) {
	for {
		frame, err := ReadFrame(conn)
		if err != nil {
			stopGroup(group, finished)
			return
		}

		switch frame.Type {
		case FrameStdin:
			_, _ = input.Write(frame.Data)
		case FrameEOF:
			_ = input.Close()
		case FrameResize:
			if peer.terminal != nil {
				_ = pty.Setsize(peer.terminal, &pty.Winsize{Rows: frame.Rows, Cols: frame.Cols})
			}
		case FrameSignal:
			if signal, known := signals[frame.Signal]; known {
				_ = syscall.Kill(-group, signal)
			}
		}
	}
}

// stopGroup asks the group to stop and kills it when it has not ended within the grace.
func stopGroup(group int, finished <-chan struct{}) {
	_ = syscall.Kill(-group, syscall.SIGTERM)
	select {
	case <-finished:
	case <-time.After(stopGrace):
		_ = syscall.Kill(-group, syscall.SIGKILL)
	}
}
