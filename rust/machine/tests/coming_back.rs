//! When the program tries again, and the proof against the service itself.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

use std::sync::Arc;
use std::sync::atomic::{AtomicUsize, Ordering};
use std::time::Duration;

use journal_machine::{Call, Calls, Transport, Unreachable, Waits, serve};
use tokio::sync::{mpsc, watch};

#[test]
fn after_failed_tries_the_wait_doubles_up_to_thirty_seconds_and_differs_a_little() {
    let mut waits = Waits::default();
    let plain: Vec<u64> = (0..7).map(|_| waits.after_failure(500).as_millis() as u64).collect();

    assert_eq!(plain, [1_000, 2_000, 4_000, 8_000, 16_000, 30_000, 30_000]);
    assert_eq!(Waits::default().after_failure(0), Duration::from_millis(800));
    assert_eq!(Waits::default().after_failure(999), Duration::from_millis(1_199));
}

#[test]
fn after_a_closed_connection_it_waits_three_seconds_at_most_and_starts_over() {
    let mut waits = Waits::default();

    waits.after_failure(500);

    assert!(waits.after_close(u64::MAX) < Duration::from_secs(3));
    assert_eq!(waits.after_failure(500), Duration::from_secs(1));
}

struct Closed;

impl Calls for Closed {
    async fn next(&mut self) -> Option<Call> {
        None
    }
}

/// Never reaches the journal, and counts its tries.
struct Away(Arc<AtomicUsize>);

impl Transport for Away {
    type Calls = Closed;

    async fn open(&mut self) -> Result<Closed, Unreachable> {
        self.0.fetch_add(1, Ordering::SeqCst);

        Err(Unreachable)
    }
}

#[tokio::test(start_paused = true)]
async fn waking_or_a_change_of_network_brings_it_back_at_once() {
    let tries = Arc::new(AtomicUsize::new(0));
    let (requests, _kept) = mpsc::channel(1);
    let (world, woken) = watch::channel(0_u64);
    let serving = tokio::spawn(serve(Away(tries.clone()), requests, woken, || {}));

    // Well into the waits of 30 seconds.
    tokio::time::sleep(Duration::from_secs(100)).await;

    let before = tries.load(Ordering::SeqCst);

    world.send(1).unwrap();
    tokio::time::sleep(Duration::from_millis(1)).await;

    assert_eq!(tries.load(Ordering::SeqCst), before + 1);
    serving.abort();
}
