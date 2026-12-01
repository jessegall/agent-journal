package main

import (
	"context"
	"errors"
	"testing"
	"time"
)

func TestTheInventoryIsSentAgainUntilTheJournalTakesIt(t *testing.T) {
	sends := 0
	send := func(context.Context) error {
		sends++
		if sends < 3 {
			return errors.New("the journal answered 502")
		}
		return nil
	}

	sendInventoryUntilSent(context.Background(), send, time.Millisecond)

	if sends != 3 {
		t.Fatalf("the inventory was sent %d times, want 3: twice refused, then taken", sends)
	}
}

func TestAHostThatStopsSendsItsInventoryNoMore(t *testing.T) {
	ctx, cancel := context.WithCancel(context.Background())
	sends := 0
	send := func(context.Context) error {
		sends++
		cancel()
		return errors.New("the journal answered 502")
	}

	sendInventoryUntilSent(ctx, send, time.Hour)

	if sends != 1 {
		t.Fatalf("a stopped host sent its inventory %d times, want 1", sends)
	}
}
