//! What the programs that answer visitors without an account share: the artifact viewer and the guest chat.

pub mod answer;
pub mod database;
pub mod limit;
pub mod request;
pub mod token;

use std::io;
use std::time::{SystemTime, UNIX_EPOCH};

/// The setting of the program with the name, from its environment.
pub fn setting(name: &str) -> io::Result<String> {
    std::env::var(name).map_err(io::Error::other)
}

/// The seconds since 1970.
pub fn seconds() -> u64 {
    SystemTime::now().duration_since(UNIX_EPOCH).unwrap_or_default().as_secs()
}
