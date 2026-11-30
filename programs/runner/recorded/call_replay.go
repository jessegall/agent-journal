package recorded

import (
	"bufio"
	"encoding/base64"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net"
	"net/http"
	"net/url"
	"sync"
	"sync/atomic"
	"testing"
	"time"

	"journal-runner/recording"
)

// orderPoll is how often a call played in order looks again whether the calls before it were asked.
const orderPoll = 5 * time.Millisecond

// LongestGap is the longest a replay waits before an answer, however long the recorded one took, so a long poll
// recorded waiting answers at once in a test.
const LongestGap = 50 * time.Millisecond

// CallReplay is the other side of a wire of calls, played from a recording: each request gets the recorded answer of
// the first call not yet played with its method and path shape, its fakes bound to the live values heard in their
// places, as calls made side by side may come in another order; a request no such call is left for fails the test
// naming it and the call the recording holds next.
type CallReplay struct {
	// Heard is told each call played with the body it was asked with, before it is answered.
	Heard func(call Call, body []byte)
	// Upgraded is handed the connection of a call the recording answered by upgrading it, after its answer's head.
	Upgraded func(call Call, connection net.Conn, buffered *bufio.ReadWriter)
	// Answering is handed each answer's body with its fakes bound and gives the body sent, as a replay that signs a
	// recorded answer again with its own secret.
	Answering func(call Call, body []byte) []byte
	// IsStreamed answers whether a call is one of a stream the live side cuts by its own timing, such as a process's
	// output: such a call matches by its path alone and binds nothing, answers as often as it is asked and need not be
	// asked at all.
	IsStreamed func(call Call) bool
	// IsLongPoll answers whether a call is a long poll, one the other side answered only once what ends it was heard:
	// it is answered once the other routes in its order group that ran while it was held have been asked here too.
	// A stream or another poll of the same route does not hold it.
	IsLongPoll func(call Call) bool
	// OrderGroup names the calls a long poll is ordered with, such as those of one container; a call of no group
	// orders nothing.
	OrderGroup func(call Call) string

	t      Failures
	calls  []Call
	played []bool
	values *recording.Values
	mutex  sync.Mutex
	// closed ends every call still held in its order, once the replay is closed.
	closed    chan struct{}
	closeOnce sync.Once

	restarting atomic.Bool
}

// NewCallReplay plays the scenario's calls on the wire, in the order they were answered.
func NewCallReplay(failures Failures, scenario Scenario, wire recording.Wire) (*CallReplay, error) {
	calls, err := scenario.calls(wire, true)
	if err != nil {
		return nil, err
	}
	return &CallReplay{t: failures, calls: calls, played: make([]bool, len(calls)), values: recording.NewValues(),
		closed: make(chan struct{})}, nil
}

// MustCallReplay is the replay of the scenario's calls on the wire for a test, failing it when they cannot be read.
func MustCallReplay(t testing.TB, scenario Scenario, wire recording.Wire) *CallReplay {
	t.Helper()
	replay, err := NewCallReplay(t, scenario, wire)
	if err != nil {
		t.Fatal(err)
	}
	return replay
}

// Failures is where a replay reports a call it cannot answer: a test, or a played daemon's own record of them.
type Failures interface {
	Error(args ...any)
	Errorf(format string, args ...any)
}

// Close ends every call still held in its order, so the server serving the replay can close.
func (replay *CallReplay) Close() {
	replay.closeOnce.Do(func() { close(replay.closed) })
}

// Closed is closed once the replay is.
func (replay *CallReplay) Closed() <-chan struct{} {
	return replay.closed
}

// Values are the live values the replay bound to the recording's fakes so far.
func (replay *CallReplay) Values() *recording.Values {
	return replay.values
}

// ServeHTTP answers the request with its recorded answer.
func (replay *CallReplay) ServeHTTP(writer http.ResponseWriter, request *http.Request) {
	body, _ := io.ReadAll(request.Body)
	replay.mutex.Lock()
	index, err := replay.take(request, body)
	replay.mutex.Unlock()
	// A call past the recording's end was made after the recorded run stopped, so nothing judges it.
	if errors.Is(err, ErrPastTheRecording) {
		http.Error(writer, err.Error(), http.StatusServiceUnavailable)
		return
	}
	if err != nil {
		replay.t.Error(err)
		http.Error(writer, err.Error(), http.StatusTeapot)
		return
	}
	call := replay.calls[index]
	if replay.Heard != nil {
		replay.Heard(call, body)
	}
	if call.Answered.Status == nil {
		select {
		case <-request.Context().Done():
		case <-replay.closed:
		}
		panic(http.ErrAbortHandler)
	}
	if call.Answered.IsUpgraded {
		if replay.isOrdered(index) && !replay.awaitEarlier(request, index) {
			replay.release(request, index)
			return
		}
		time.Sleep(min(call.Gap, LongestGap))
		replay.upgrade(writer, call)
		return
	}
	for name, value := range call.Answered.Headers {
		writer.Header().Set(name, replay.values.Live(value))
	}
	writer.Header().Del("Content-Length")
	writer.WriteHeader(*call.Answered.Status)
	// The head goes at once and the body in its order, as a stream's head came long before the end it was recorded at.
	if flusher, isFlushing := writer.(http.Flusher); isFlushing {
		flusher.Flush()
	}
	if replay.isOrdered(index) && !replay.awaitEarlier(request, index) {
		replay.release(request, index)
		return
	}
	time.Sleep(min(call.Gap, LongestGap))
	answer, _ := base64.StdEncoding.DecodeString(call.Answered.Body)
	live := []byte(replay.values.Live(string(answer)))
	if replay.Answering != nil {
		live = replay.Answering(call, live)
	}
	_, _ = writer.Write(live)
}

// AssertPlayedWhole fails the test when a recorded call was never asked.
func (replay *CallReplay) AssertPlayedWhole(t Failures) {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	for index, call := range replay.calls {
		if !replay.played[index] && replay.isRequired(index) {
			request := call.Request()
			t.Errorf("the recorded call %s %s of exchange %s was never asked", request.Method, request.Path, call.Exchange)
		}
	}
}

// IsPlayedWhole answers whether every required recorded request has arrived.
func (replay *CallReplay) IsPlayedWhole() bool {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	for index, played := range replay.played {
		if !played && replay.isRequired(index) {
			return false
		}
	}
	return true
}

// HasUnplayed answers whether a call of the method and path, as recorded, is still to be asked.
func (replay *CallReplay) HasUnplayed(method, path string) bool {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	for index, call := range replay.calls {
		request := call.Request()
		if !replay.played[index] && request.Method == method && request.Path == path {
			return true
		}
	}
	return false
}

// ErrPastTheRecording is a call asked after every recorded call was played: the recording ended before it.
var ErrPastTheRecording = errors.New("was asked after every recorded call was played")

// RestartHost marks the polls the ending host leaves waiting as never asked, for the host that starts after it, and
// settles the calls the recorded host left unanswered when it was killed, which no later host asks.
func (replay *CallReplay) RestartHost() {
	replay.restarting.Store(true)
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	next := replay.firstUnplayedRequired()
	for index := range replay.calls[:max(next, 0)] {
		if !replay.played[index] && replay.calls[index].Answered.Status == nil {
			replay.played[index] = true
		}
	}
}

// firstUnplayedRequired is the index of the earliest required call still to be asked, or -1 when none is.
func (replay *CallReplay) firstUnplayedRequired() int {
	for index := range replay.calls {
		if !replay.played[index] && replay.isRequired(index) {
			return index
		}
	}
	return -1
}

// NextUnplayedIs answers whether the earliest required call still to be asked, in recorded order, has the method and
// path: every call recorded before it has been asked.
func (replay *CallReplay) NextUnplayedIs(method, path string) bool {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	next := replay.firstUnplayedRequired()
	if next < 0 {
		return false
	}
	request := replay.calls[next].Request()
	return request.Method == method && request.Path == path
}

// PlayedCount answers how many calls of the method and path have been asked so far.
func (replay *CallReplay) PlayedCount(method, path string) int {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	count := 0
	for index, call := range replay.calls {
		request := call.Request()
		if replay.played[index] && request.Method == method && request.Path == path {
			count++
		}
	}
	return count
}

func (replay *CallReplay) isOrdered(index int) bool {
	call := replay.calls[index]
	return replay.isLongPoll(call) && replay.OrderGroup != nil && replay.OrderGroup(call) != "" &&
		!replay.isStreamed(index)
}

func (replay *CallReplay) isLongPoll(call Call) bool {
	return replay.IsLongPoll != nil && replay.IsLongPoll(call)
}

func (replay *CallReplay) isStreamed(index int) bool {
	return replay.IsStreamed != nil && replay.IsStreamed(replay.calls[index])
}

func (replay *CallReplay) isRequired(index int) bool {
	call := replay.calls[index]
	return !replay.isStreamed(index) && (call.Answered.Status != nil || !replay.isLongPoll(call))
}

// awaitEarlier waits until every call that was asked while the call waited for its answer, when recorded, was asked
// here, and answers whether the request is still there to be answered.
// release gives a recorded poll back when its asker left before its turn came while the replay restarts its host: the
// call was never answered, so the next lifetime's poll takes it.
func (replay *CallReplay) release(request *http.Request, index int) {
	if request.Context().Err() == nil || !replay.restarting.Load() {
		return
	}
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	replay.played[index] = false
}

func (replay *CallReplay) awaitEarlier(request *http.Request, index int) bool {
	for !replay.isEarlierPlayed(index) {
		select {
		case <-request.Context().Done():
			return false
		case <-replay.closed:
			return false
		case <-time.After(orderPoll):
		}
	}
	return true
}

// isEarlierPlayed answers whether the other routes in the group were asked while the poll waited.
func (replay *CallReplay) isEarlierPlayed(index int) bool {
	replay.mutex.Lock()
	defer replay.mutex.Unlock()
	poll := replay.calls[index]
	answered := poll.AskedAt + poll.Gap.Microseconds()
	group := replay.OrderGroup(poll)
	for other, call := range replay.calls {
		if replay.played[other] || replay.isStreamed(other) || call.Exchange != poll.Exchange ||
			replay.OrderGroup(call) != group {
			continue
		}
		// A recording can overlap two hosts' polls on restart. The live host sends its next poll only after this one returns.
		request := call.Request()
		if request.Method == poll.Answered.Method && request.Path == poll.Answered.Path {
			continue
		}
		if call.AskedAt > poll.AskedAt && call.AskedAt < answered {
			return false
		}
	}
	return true
}

// take is the first call not yet played that the request is, or a streamed call it is, with the request's live
// values bound.
// candidatesAfterFit is how many further calls a request is weighed against once one fits, as the call naming its
// very values is recorded near the first that fits.
const candidatesAfterFit = 32

func (replay *CallReplay) take(request *http.Request, body []byte) (int, error) {
	asked := request.Method + " " + request.URL.Path
	next := -1
	var nearest error
	chosen, chosenValues, fewest, looked := -1, (*recording.Values)(nil), 0, 0
	for index := range replay.calls {
		if chosen >= 0 && looked >= candidatesAfterFit {
			break
		}
		streamed := replay.isStreamed(index)
		if replay.played[index] && !streamed {
			continue
		}
		if next < 0 && !streamed {
			next = index
		}
		tried, err := replay.pathBound(index, request)
		if err == nil && !streamed {
			err = replay.bodyBound(tried, index, body)
		}
		if err == nil && streamed {
			// A stream's calls match by their path and bind nothing: the live side cuts them by its own timing.
			replay.played[index] = true
			return index, nil
		}
		if err == nil {
			// Of the calls the request fits, the one naming the very values heard wins: concurrent calls that
			// differ only in a value, such as two images' checks, are never bound crosswise.
			renames := tried.RenamesSince(replay.values)
			if chosen < 0 || renames < fewest {
				chosen, chosenValues, fewest = index, tried, renames
			}
			if renames == 0 {
				break
			}
			looked++
			continue
		}
		var refusal bodyRefusal
		if nearest == nil && errors.As(err, &refusal) {
			nearest = err
		}
	}
	if chosen >= 0 {
		replay.values = chosenValues
		replay.played[chosen] = true
		return chosen, nil
	}
	if read, isRead := replay.playedRead(request); isRead {
		return read, nil
	}
	// Every call the recording needs was asked, so what comes now was asked after the recorded run stopped.
	if next < 0 || replay.firstUnplayedRequired() < 0 {
		return 0, fmt.Errorf("%s: %w", asked, ErrPastTheRecording)
	}
	following := replay.calls[next].Request()
	if nearest != nil {
		return 0, fmt.Errorf("%s was asked where the recording holds %s %s next, and %w", asked,
			following.Method, following.Path, nearest)
	}
	return 0, fmt.Errorf("%s was asked where the recording holds %s %s next", asked, following.Method, following.Path)
}

// playedRead is a read the host asks again, answered as the recording answered it the first time: a GET changes
// nothing, so a host that reads an image or a container once more than the recording did is told the same.
func (replay *CallReplay) playedRead(request *http.Request) (int, bool) {
	if request.Method != http.MethodGet {
		return 0, false
	}
	for index, call := range replay.calls {
		if !replay.played[index] || call.Answered.Method != http.MethodGet {
			continue
		}
		if replay.values.Live(call.Answered.Path) == request.URL.Path {
			return index, true
		}
	}
	return 0, false
}

// pathBound binds the request's live values in its path to the call's fakes on a copy of the bindings, which a
// request of another method or path shape refuses.
func (replay *CallReplay) pathBound(index int, request *http.Request) (*recording.Values, error) {
	call := replay.calls[index].Request()
	tried := replay.values.Copy()
	if call.Method != request.Method {
		return nil, fmt.Errorf("%s is not %s", request.Method, call.Method)
	}
	recordedPath, _ := json.Marshal(call.Path)
	heardPath, _ := json.Marshal(request.URL.Path)
	if err := tried.Hear(replay.placeOf(index).Within("path"), recordedPath, heardPath); err != nil {
		return nil, err
	}
	// The query tells calls of one path apart, as a stop's grace does.
	recorded := call.Query
	if recorded == nil {
		recorded = map[string]string{}
	}
	recordedQuery, _ := json.Marshal(recorded)
	heardQuery, _ := json.Marshal(firstValuesOf(request.URL.Query()))
	if err := tried.Hear(replay.placeOf(index).Within("query"), recordedQuery, heardQuery); err != nil {
		return nil, err
	}
	return tried, nil
}

// firstValuesOf keeps the first value of each query parameter, as a recording keeps them.
func firstValuesOf(query url.Values) map[string]string {
	first := map[string]string{}
	for name, values := range query {
		first[name] = values[0]
	}
	return first
}

// bodyBound binds the live values of the request's body to the call's fakes on the bindings, which a body of another
// shape refuses.
func (replay *CallReplay) bodyBound(tried *recording.Values, index int, body []byte) error {
	call := replay.calls[index]
	sent, _ := base64.StdEncoding.DecodeString(call.Asked.Body)
	if !json.Valid(sent) || !json.Valid(body) {
		return nil
	}
	if err := tried.Hear(replay.placeOf(index).Within("body"), sent, body); err != nil {
		return bodyRefusal{call: call, reason: err}
	}
	return nil
}

func (replay *CallReplay) placeOf(index int) recording.Place {
	return recording.Place{Exchange: replay.calls[index].Exchange, Event: index}
}

// bodyRefusal is why a recorded call of the asked method and path did not take the request's body.
type bodyRefusal struct {
	call   Call
	reason error
}

func (refusal bodyRefusal) Error() string {
	request := refusal.call.Request()
	return fmt.Sprintf("the recorded %s %s of exchange %s differs in its body: %v", request.Method,
		request.Path, refusal.call.Exchange, refusal.reason)
}

func (refusal bodyRefusal) Unwrap() error {
	return refusal.reason
}

// upgrade answers with the recorded head of an upgraded call and hands the connection on.
func (replay *CallReplay) upgrade(writer http.ResponseWriter, call Call) {
	hijacker, able := writer.(http.Hijacker)
	if !able {
		replay.t.Errorf("the call %s %s cannot be upgraded on this server", call.Answered.Method, call.Answered.Path)
		return
	}
	connection, buffered, err := hijacker.Hijack()
	if err != nil {
		replay.t.Error(err)
		return
	}
	_, _ = fmt.Fprintf(buffered, "HTTP/1.1 %d %s\r\n", *call.Answered.Status, http.StatusText(*call.Answered.Status))
	for name, value := range call.Answered.Headers {
		_, _ = fmt.Fprintf(buffered, "%s: %s\r\n", name, replay.values.Live(value))
	}
	_, _ = buffered.WriteString("\r\n")
	_ = buffered.Flush()
	if replay.Upgraded == nil {
		_ = connection.Close()
		return
	}
	replay.Upgraded(call, connection, buffered)
}
