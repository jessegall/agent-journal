//! Whether somebody uses the keyboard or the mouse. Only how long ago is read, never what was typed or where.

use std::sync::Arc;
use std::time::{SystemTime, UNIX_EPOCH};

use super::{Found, Held, Sense, Setup};
use crate::System;

/// Input longer ago than this leaves the machine free, in seconds.
const QUIET_AFTER: u64 = 120;

/// The kinds of session a person sits at or signs in to.
const INTERACTIVE: [&str; 4] = ["x11", "wayland", "mir", "tty"];

/// The sense of input.
pub struct Input<S> {
    system: Arc<S>,
    is_mac: bool,
    is_unattended: bool,
    held: Held<Found>,
}

impl<S: System + Send + Sync> Input<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, setup: &Setup) -> Self {
        Self { system, is_mac: setup.is_mac, is_unattended: setup.is_unattended, held: Held::default() }
    }

    /// The Mac says in nanoseconds how long ago the last input was.
    fn mac(&self) -> Option<bool> {
        let printed = self.system.run("ioreg", &["-r", "-c", "IOHIDSystem", "-d", "1"])?;
        let (_, after) = printed.split_once("\"HIDIdleTime\" = ")?;
        let idle: u64 = after.split_whitespace().next()?.parse().ok()?;

        Some(idle < QUIET_AFTER * 1_000_000_000)
    }

    /// Every interactive session of Linux has to be idle, as `logind` sees it.
    fn linux(&self) -> Option<bool> {
        let listed = self.system.run("loginctl", &["list-sessions", "--no-legend"])?;
        let ids: Vec<&str> = listed.lines().filter_map(|line| line.split_whitespace().next()).collect();

        if ids.is_empty() {
            return Some(false);
        }

        let mut arguments = vec!["show-session"];
        arguments.extend(&ids);
        arguments.extend(["-p", "Class", "-p", "Type", "-p", "IdleHint", "-p", "IdleSinceHint"]);

        let shown = self.system.run("loginctl", &arguments)?;
        let sessions: Vec<&str> = shown.split("\n\n").collect();

        if sessions.len() != ids.len() {
            return None;
        }

        let now = SystemTime::now().duration_since(UNIX_EPOCH).ok()?.as_secs();
        let mut is_used = false;

        for session in sessions {
            is_used |= self.uses(session, now)?;
        }

        Some(is_used)
    }

    /// Whether this session is in use; none when it does not say.
    fn uses(&self, session: &str, now: u64) -> Option<bool> {
        let property = |name: &str| session.lines().find_map(|line| line.strip_prefix(name)?.strip_prefix('='));
        let class = property("Class")?;
        let is_interactive = class == "user" && INTERACTIVE.contains(&property("Type")?);

        if !is_interactive {
            return Some(false);
        }

        // Nobody was to work at an unattended machine, so a session there is enough.
        if self.is_unattended || property("IdleHint")? != "yes" {
            return Some(true);
        }

        let since: u64 = property("IdleSinceHint")?.parse().ok()?;

        Some(now.saturating_sub(since / 1_000_000) < QUIET_AFTER)
    }
}

impl<S: System + Send + Sync> Sense for Input<S> {
    fn look(&self) -> Found {
        self.held.get(|| Found::of(if self.is_mac { self.mac() } else { self.linux() }))
    }
}
