package executor

import (
	"net"
	"sync"
	"time"
)

// DrainGrace is how long the executor goes on serving once its program has ended and no part runs: a supervised run
// of several parts starts its next part well within it, so custody of a run outlives the driver.
const DrainGrace = 5 * time.Second

// parts counts the parts running now and when the last one ended.
type parts struct {
	mutex   sync.Mutex
	running int
	ended   time.Time
}

func (counted *parts) started() {
	counted.mutex.Lock()
	defer counted.mutex.Unlock()
	counted.running++
}

func (counted *parts) finished() {
	counted.mutex.Lock()
	defer counted.mutex.Unlock()
	counted.running--
	counted.ended = time.Now()
}

// isIdleFor answers whether no part runs and none has ended within the grace.
func (counted *parts) isIdleFor(grace time.Duration) bool {
	counted.mutex.Lock()
	defer counted.mutex.Unlock()
	return counted.running == 0 && time.Since(counted.ended) >= grace
}

// Drain closes the listener once no part has run for the grace, so a run in custody finishes before the executor
// ends; it is called when the container's program has ended.
func (server Server) Drain(listener *net.UnixListener, grace time.Duration) {
	for !server.parts.isIdleFor(grace) {
		time.Sleep(grace / 10)
	}
	_ = listener.Close()
}
