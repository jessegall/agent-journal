//! How many connections may be without a proof, and how many may start in a second.

use std::collections::HashMap;
use std::sync::{Arc, Mutex};
use std::time::Duration;

use tokio::time::Instant;

use crate::{Caller, held};

/// The most connections without a proof, of all callers together.
const MOST_UNPROVEN: usize = 100;

/// The most connections without a proof of one address, so it never holds all places.
const MOST_UNPROVEN_FOR_ADDRESS: usize = 10;

/// The most connections one address starts in a second.
const MOST_A_SECOND_FOR_ADDRESS: u32 = 50;

/// The most connections all addresses together start in a second.
const MOST_A_SECOND: u32 = 200;

/// Counts who is at the door.
#[derive(Clone, Default)]
pub struct Gate {
    counts: Arc<Mutex<Counts>>,
}

#[derive(Default)]
struct Counts {
    unproven: usize,
    unproven_by: HashMap<Caller, usize>,
    second: Option<Instant>,
    started: u32,
    started_by: HashMap<Caller, u32>,
}

/// One place among the connections without a proof, given back when it is dropped.
pub struct Pass {
    counts: Arc<Mutex<Counts>>,
    caller: Caller,
}

impl Gate {
    /// A place for a connection of this caller; none when a limit is reached.
    pub fn enter(&self, caller: Caller) -> Option<Pass> {
        let mut counts = held(&self.counts);
        let now = Instant::now();

        if counts.second.is_none_or(|second| now - second >= Duration::from_secs(1)) {
            counts.second = Some(now);
            counts.started = 0;
            counts.started_by.clear();
        }

        let of_caller = counts.started_by.get(&caller).copied().unwrap_or(0);

        let unproven_of_caller = counts.unproven_by.get(&caller).copied().unwrap_or(0);
        let is_full = counts.unproven >= MOST_UNPROVEN || unproven_of_caller >= MOST_UNPROVEN_FOR_ADDRESS;
        let is_rushed = counts.started >= MOST_A_SECOND || of_caller >= MOST_A_SECOND_FOR_ADDRESS;

        if is_full || is_rushed {
            return None;
        }

        counts.unproven += 1;
        counts.unproven_by.insert(caller, unproven_of_caller + 1);
        counts.started += 1;
        counts.started_by.insert(caller, of_caller + 1);

        Some(Pass { counts: self.counts.clone(), caller })
    }
}

impl Drop for Pass {
    fn drop(&mut self) {
        let mut counts = held(&self.counts);

        counts.unproven = counts.unproven.saturating_sub(1);

        if let Some(of_caller) = counts.unproven_by.get_mut(&self.caller) {
            *of_caller = of_caller.saturating_sub(1);

            if *of_caller == 0 {
                counts.unproven_by.remove(&self.caller);
            }
        }
    }
}
