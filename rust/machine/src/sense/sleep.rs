//! Whether the machine sleeps or is about to.
//!
//! Seen only at a look: a Mac woken without a screen or with a lid that puts it to sleep, and Linux once `logind`
//! prepares for it. A sleep that begins a moment later is not seen; it stops the run, and waking shows in the clock.

use std::sync::Arc;

use super::{Found, Held, Sense};
use crate::System;

/// The sense of sleep.
pub struct Sleep<S> {
    system: Arc<S>,
    is_mac: bool,
    held: Held<Found>,
}

impl<S: System + Send + Sync> Sleep<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, is_mac: bool) -> Self {
        Self { system, is_mac, held: Held::default() }
    }

    fn mac(&self) -> Option<bool> {
        let state = self.system.run("pmset", &["-g", "systemstate"])?;
        let (_, capabilities) = state.split_once("System Capabilities are:")?;

        if !capabilities.lines().next()?.contains("Graphics") {
            return Some(true);
        }

        // A Mac without a lid prints nothing.
        let lid = self.system.run("ioreg", &["-r", "-k", "AppleClamshellState", "-d", "1"])?;
        let is_yes = |name: &str| lid.contains(&format!("\"{name}\" = Yes"));

        Some(is_yes("AppleClamshellState") && is_yes("AppleClamshellCausesSleep"))
    }

    fn linux(&self) -> Option<bool> {
        let printed = self.system.run(
            "busctl",
            &[
                "get-property",
                "org.freedesktop.login1",
                "/org/freedesktop/login1",
                "org.freedesktop.login1.Manager",
                "PreparingForSleep",
                "PreparingForShutdown",
            ],
        )?;
        let answers: Vec<&str> = printed.lines().map(str::trim).collect();

        match answers.as_slice() {
            ["b false", "b false"] => Some(false),
            ["b true", "b true" | "b false"] | ["b false", "b true"] => Some(true),
            _ => None,
        }
    }
}

impl<S: System + Send + Sync> Sense for Sleep<S> {
    fn look(&self) -> Found {
        self.held.get(|| Found::of(if self.is_mac { self.mac() } else { self.linux() }))
    }
}
