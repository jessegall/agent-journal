//! The two limits on recovery segments and the order in which segments are made.

use std::sync::Arc;
use std::sync::atomic::{AtomicU64, Ordering};
use tokio::sync::{OwnedSemaphorePermit, Semaphore, watch};

/// Maximum bytes in one recovery segment.
pub const SEGMENT_BYTES: usize = 1024 * 1024;
/// Maximum reserved segments for one stream.
pub const STREAM_SEGMENTS: usize = 64;
/// Maximum reserved segments across the program.
pub const TOTAL_SEGMENTS: usize = 512;

/// The segments that all streams of the program share.
#[derive(Clone)]
pub struct DiskLedger {
    total: Arc<Semaphore>,
    size: usize,
    per_stream: usize,
    order: Arc<AtomicU64>,
    freed: watch::Sender<u64>,
}

/// The segments of one stream under the shared limit.
pub struct StreamLedger {
    shared: DiskLedger,
    stream: Arc<Semaphore>,
}

/// A place held until its segment has been removed.
pub struct SegmentPermit {
    _total: OwnedSemaphorePermit,
    _stream: OwnedSemaphorePermit,
}

impl Default for DiskLedger {
    fn default() -> Self {
        Self::new(TOTAL_SEGMENTS, STREAM_SEGMENTS)
    }
}

impl DiskLedger {
    /// Starts an empty ledger with these limits, never above the built-in ones.
    pub fn new(size: usize, per_stream: usize) -> Self {
        let size = size.clamp(2, TOTAL_SEGMENTS);
        Self {
            total: Arc::new(Semaphore::new(size)),
            size,
            per_stream: per_stream.clamp(2, STREAM_SEGMENTS),
            order: Arc::new(AtomicU64::new(0)),
            freed: watch::channel(0).0,
        }
    }

    /// Gives the ledger of one stream.
    pub fn stream(&self) -> StreamLedger {
        StreamLedger { shared: self.clone(), stream: Arc::new(Semaphore::new(self.per_stream)) }
    }

    /// Returns the number of segments reserved in the program.
    pub fn used(&self) -> usize {
        self.size - self.total.available_permits()
    }

    /// Makes every order given out from now on come after this one.
    pub fn passed(&self, order: u64) {
        self.order.fetch_max(order.saturating_add(1), Ordering::Relaxed);
    }

    /// Tells every waiting stream that a segment was released.
    pub fn release(&self, permit: Option<SegmentPermit>) {
        drop(permit);
        self.freed.send_modify(|count| *count = count.wrapping_add(1));
    }

    /// Watches for released segments.
    pub fn freed(&self) -> watch::Receiver<u64> {
        self.freed.subscribe()
    }
}

impl StreamLedger {
    /// Reserves one place under both limits, or none when one of them is reached.
    pub fn try_reserve(&self) -> Option<SegmentPermit> {
        let stream = self.stream.clone().try_acquire_owned().ok()?;
        let total = self.shared.total.clone().try_acquire_owned().ok()?;
        Some(SegmentPermit { _total: total, _stream: stream })
    }

    /// Takes the order of the next segment.
    pub fn next_order(&self) -> u64 {
        self.shared.order.fetch_add(1, Ordering::Relaxed)
    }

    /// Releases the place of a removed segment.
    pub fn release(&self, permit: Option<SegmentPermit>) {
        self.shared.release(permit);
    }
}
