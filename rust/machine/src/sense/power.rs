//! Whether the machine runs on battery. Only what it draws from is read.

use std::fs;
use std::path::{Path, PathBuf};
use std::sync::Arc;

use super::{Found, Held, Sense, Setup};
use crate::System;

/// The sense of power: busy on battery.
pub struct Power<S> {
    system: Arc<S>,
    is_mac: bool,
    supplies: PathBuf,
    held: Held<Found>,
}

impl<S: System + Send + Sync> Power<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, setup: &Setup) -> Self {
        let supplies = setup.root.join("sys/class/power_supply");

        Self { system, is_mac: setup.is_mac, supplies, held: Held::default() }
    }

    /// The Mac says in the first line what it draws from.
    fn mac(&self) -> Option<bool> {
        let printed = self.system.run("pmset", &["-g", "batt"])?;
        let first = printed.lines().next()?;

        if first.contains("'Battery Power'") { Some(true) } else { first.contains("'AC Power'").then_some(false) }
    }

    /// Linux lists its supplies. With a mains supply, on battery is when none is online. Without one, it is when a battery
    /// of the machine itself runs down, such as on a laptop that lists no mains; a server has neither.
    fn linux(&self) -> Option<bool> {
        let Ok(listed) = fs::read_dir(&self.supplies) else { return Some(false) };
        let mut mains = Vec::new();
        let mut runs_down = false;

        for supply in listed {
            let folder = supply.ok()?.path();
            let kind = fs::read_to_string(folder.join("type")).ok()?;

            if kind.trim() == "Mains" {
                mains.push(fs::read_to_string(folder.join("online")).ok()?.trim() == "1");
            }

            runs_down |= kind.trim() == "Battery" && is_running_down(&folder);
        }

        Some(if mains.is_empty() { runs_down } else { !mains.contains(&true) })
    }
}

/// Whether this battery powers the machine now; that of a mouse or another device does not.
fn is_running_down(battery: &Path) -> bool {
    let says = |file: &str, word: &str| fs::read_to_string(battery.join(file)).is_ok_and(|text| text.trim() == word);

    says("status", "Discharging") && !says("scope", "Device")
}

impl<S: System + Send + Sync> Sense for Power<S> {
    fn look(&self) -> Found {
        self.held.get(|| Found::of(if self.is_mac { self.mac() } else { self.linux() }))
    }
}
