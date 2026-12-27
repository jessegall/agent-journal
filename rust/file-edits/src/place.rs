//! The one place in which a report is worked out, so the edits of all agents together take one processor at most.

use laravel::OrAbort;
use tokio::sync::{Semaphore, SemaphorePermit};

/// The most reports that are held at once, from when one comes until PHP recorded it. Each is in memory.
pub const REPORTS_MOST: usize = 16;

/// A place for one report at a time, with a room in which others wait for it.
pub struct Place {
    place: Semaphore,
    room: Semaphore,
}

/// A seat in the room, for as long as this is held.
pub struct Seat<'place>(#[allow(dead_code)] SemaphorePermit<'place>);

/// The place itself, for as long as this is held.
pub struct Turn<'place>(#[allow(dead_code)] SemaphorePermit<'place>);

impl Place {
    /// A free place with an empty room.
    pub const fn new() -> Self {
        Self { place: Semaphore::const_new(1), room: Semaphore::const_new(REPORTS_MOST) }
    }

    /// Takes a seat in the room. With a full room it aborts at once, with the status at which a sender tries again later.
    pub fn take_seat(&self) -> laravel::Result<Seat<'_>> {
        Ok(Seat(self.room.try_acquire().ok().or_abort(503)?))
    }

    /// Waits for the place, in the order in which reports came.
    pub async fn take_turn(&self) -> laravel::Result<Turn<'_>> {
        Ok(Turn(self.place.acquire().await.ok().or_abort(503)?))
    }
}

impl Default for Place {
    fn default() -> Self {
        Self::new()
    }
}
