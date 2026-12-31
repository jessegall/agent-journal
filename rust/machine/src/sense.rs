//! Whether something on the machine has a claim on it: a person, a call, sleep, or too little memory or disk.
//!
//! Nothing here runs on a timer. A look starts its programs when somebody asks, and its answer holds for a few seconds,
//! so many askers at once start each program once. Only the answer is kept, never what a program printed.

mod capture;
mod disk;
mod input;
mod memory;
mod power;
mod run;
mod sleep;

use std::path::PathBuf;
use std::sync::{Arc, Mutex, PoisonError};
use std::time::{Duration, Instant};

use crate::System;

pub use capture::Capture;
pub use disk::Disk;
pub use input::Input;
pub use memory::Memory;
pub use power::Power;
pub use run::Bounded;
pub use sleep::Sleep;

/// How long an answer holds.
pub const HOLDS_FOR: Duration = Duration::from_secs(5);

/// What a look found.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Found {
    /// Nothing has a claim on the machine.
    Free,
    /// Something has.
    Busy,
    /// It could not be seen.
    NotKnown,
}

impl Found {
    /// Whether the machine takes nothing new: what is not known counts as busy.
    pub fn keeps_off(self) -> bool {
        self != Self::Free
    }

    /// What a yes, a no or no answer to "is it busy?" comes to.
    fn of(busy: Option<bool>) -> Self {
        busy.map_or(Self::NotKnown, |busy| if busy { Self::Busy } else { Self::Free })
    }
}

/// One thing that can have a claim on the machine.
pub trait Sense: Send {
    /// Whether it has one now.
    fn look(&self) -> Found;
}

/// A sense of something there is an amount of.
pub trait Gauge: Sense {
    /// How much is free, in bytes; none when it cannot be told.
    fn free_bytes(&self) -> Option<u64>;
}

/// A made-up sense, which answers what it was told.
#[derive(Clone, Copy, Debug)]
pub struct Told {
    /// What a look finds.
    pub found: Found,
    /// How much is free.
    pub free_bytes: Option<u64>,
}

impl Told {
    /// One that finds this and has no amount.
    pub fn of(found: Found) -> Self {
        Self { found, free_bytes: None }
    }
}

impl Sense for Told {
    fn look(&self) -> Found {
        self.found
    }
}

impl Gauge for Told {
    fn free_bytes(&self) -> Option<u64> {
        self.free_bytes
    }
}

/// An answer that holds for a while, so it is worked out once for all who ask meanwhile.
struct Held<T> {
    last: Mutex<Option<(Instant, T)>>,
}

impl<T> Default for Held<T> {
    fn default() -> Self {
        Self { last: Mutex::new(None) }
    }
}

impl<T: Copy> Held<T> {
    fn get(&self, read: impl FnOnce() -> T) -> T {
        let mut last = self.last.lock().unwrap_or_else(PoisonError::into_inner);

        match *last {
            Some((at, answer)) if at.elapsed() < HOLDS_FOR => answer,
            _ => {
                let answer = read();
                *last = Some((Instant::now(), answer));

                answer
            }
        }
    }
}

/// What is known about the machine before anything is looked at.
#[derive(Clone, Debug)]
pub struct Setup {
    /// Whether this is a Mac; else it is taken for Linux.
    pub is_mac: bool,
    /// Whether its owner answered at the machine that nobody works at it.
    pub is_unattended: bool,
    /// The root the files of Linux are read under.
    pub root: PathBuf,
    /// A folder on the disk the runs are kept on.
    pub disk_at: PathBuf,
    /// The socket of Docker; none when the machine has none.
    pub docker: Option<PathBuf>,
    /// The memory one run takes.
    pub run_memory_bytes: u64,
    /// The disk one run takes.
    pub run_disk_bytes: u64,
}

/// Every sense of a machine.
pub struct Senses {
    /// Whether somebody uses the keyboard or the mouse.
    pub input: Box<dyn Sense>,
    /// Whether a microphone or camera is in use, as in a call.
    pub capture: Box<dyn Sense>,
    /// Whether it sleeps or is about to.
    pub sleep: Box<dyn Sense>,
    /// Whether memory is short.
    pub memory: Box<dyn Gauge>,
    /// Whether disk is short.
    pub disk: Box<dyn Gauge>,
    /// Whether it runs on battery.
    pub power: Box<dyn Sense>,
}

impl Senses {
    /// The senses of the system the program runs on.
    pub fn of<S: System + Send + Sync + 'static>(system: Arc<S>, setup: &Setup) -> Self {
        let memory = Box::new(Memory::new(system.clone(), setup));
        let disk = Box::new(Disk::new(system.clone(), setup));
        let power = Box::new(Power::new(system.clone(), setup));

        // A Linux inside Windows cannot see what the person at Windows does.
        let is_guest = !setup.is_mac
            && std::fs::read_to_string(setup.root.join("proc/version"))
                .is_ok_and(|version| version.to_ascii_lowercase().contains("microsoft"));

        if is_guest {
            let unseen = || Box::new(Told::of(Found::NotKnown));

            return Self { input: unseen(), capture: unseen(), sleep: unseen(), memory, disk, power };
        }

        // A Linux server has no sound service to ask, and its input sense refuses as soon as somebody signs in.
        let capture: Box<dyn Sense> = if setup.is_unattended && !setup.is_mac {
            Box::new(Told::of(Found::Free))
        } else {
            Box::new(Capture::new(system.clone(), setup.is_mac))
        };

        Self {
            input: Box::new(Input::new(system.clone(), setup)),
            capture,
            sleep: Box::new(Sleep::new(system, setup.is_mac)),
            memory,
            disk,
            power,
        }
    }
}
