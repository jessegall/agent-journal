//! The service `connections`: who of the machines is let in, what is asked of one, and what PHP hears of it.
//!
//! A connection has a carrier, any stream of bytes, and on it the proof: TLS 1.3 with the key of each side as it is.
//! What is asked after the proof goes through [`Link`].

mod api;
mod arrival;
mod connections;
mod door;
mod folders;
mod gate;
mod http_link;
mod hub;
mod journal;
mod link;
mod programs;
mod proof;
mod report;
mod secrets;
mod session;
mod state;

use std::time::{SystemTime, UNIX_EPOCH};

pub use api::{configure, configure_with_folders, configure_with_programs, program, serve};
pub use arrival::{Arrival, Caller, Door};
pub use connections::Connections;
pub use door::listen;
pub use folders::Folders;
pub use gate::{Gate, Pass};
pub use hub::Hub;
pub use journal::{Answered, Away, HttpJournal, Journal};
pub use link::{Events, Link, Lost, Reply};
pub use proof::{Bounded, Proven};
pub use report::Report;
pub use secrets::Secrets;
pub use state::{Doors, Line, Machine, State};

/// The most machines that are connected at once.
pub const MOST_MACHINES: usize = 50;

/// The time now, in seconds since 1970.
fn now() -> wire::Timestamp {
    SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_secs())
}

/// The value behind the lock. Nothing panics while one is held, so a poisoned one is whole.
fn held<T>(lock: &std::sync::Mutex<T>) -> std::sync::MutexGuard<'_, T> {
    lock.lock().unwrap_or_else(std::sync::PoisonError::into_inner)
}
