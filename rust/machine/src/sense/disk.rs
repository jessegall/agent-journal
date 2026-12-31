//! How much disk is free where the runs are kept, and whether it is short. The disk inside Docker's own virtual
//! machine is not seen.

use std::path::PathBuf;
use std::sync::Arc;

use super::{Found, Gauge, Held, Sense, Setup};
use crate::System;

/// The sense of disk.
pub struct Disk<S> {
    system: Arc<S>,
    at: PathBuf,
    run_bytes: u64,
    held: Held<Option<u64>>,
}

impl<S: System + Send + Sync> Disk<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, setup: &Setup) -> Self {
        Self { system, at: setup.disk_at.clone(), run_bytes: setup.run_disk_bytes, held: Held::default() }
    }

    /// The blocks of 1024 bytes `df` calls available, which stand before the share that is used.
    fn read(&self) -> Option<u64> {
        let printed = self.system.run("df", &["-P", "-k", self.at.to_str()?])?;
        let words: Vec<&str> = printed.lines().nth(1)?.split_whitespace().collect();
        let used = words.iter().position(|word| word.ends_with('%'))?;
        let blocks: u64 = words.get(used.checked_sub(1)?)?.parse().ok()?;

        blocks.checked_mul(1024)
    }
}

impl<S: System + Send + Sync> Sense for Disk<S> {
    fn look(&self) -> Found {
        Found::of(self.free_bytes().map(|free| free < self.run_bytes))
    }
}

impl<S: System + Send + Sync> Gauge for Disk<S> {
    fn free_bytes(&self) -> Option<u64> {
        self.held.get(|| self.read())
    }
}
