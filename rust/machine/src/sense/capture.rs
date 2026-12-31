//! Whether a microphone or camera is in use. Only that it is, never by whom, which one or what it takes in.
//!
//! A call that is muted and has no camera can go unseen, and so can a device the system does not list.

use std::sync::Arc;

use serde_json::Value;

use super::{Found, Held, Sense};
use crate::System;

/// What a Mac writes while sound comes in, or while one of its camera services keeps it awake.
const MAC_SIGNS: [&str; 4] = ["audio-in", "(cameracaptured)", "(VDCAssistant)", "(UVCAssistant)"];

/// The sense of capture.
pub struct Capture<S> {
    system: Arc<S>,
    is_mac: bool,
    held: Held<Found>,
}

impl<S: System + Send + Sync> Capture<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, is_mac: bool) -> Self {
        Self { system, is_mac, held: Held::default() }
    }

    /// The Mac lists what keeps it awake, which a recording and a camera do.
    fn mac(&self) -> Option<bool> {
        let printed = self.system.run("pmset", &["-g", "assertions"])?;

        printed
            .contains("Assertion status system-wide")
            .then(|| MAC_SIGNS.iter().any(|sign| printed.contains(sign)))
    }

    /// PipeWire says of each source whether it runs.
    fn linux(&self) -> Option<bool> {
        let printed = self.system.run("pw-dump", &[])?;
        let objects: Vec<Value> = serde_json::from_str(&printed).ok()?;

        if objects.is_empty() {
            return None;
        }

        Some(objects.iter().any(|object| {
            let class = object.pointer("/info/props/media.class").and_then(Value::as_str);
            let state = object.pointer("/info/state").and_then(Value::as_str);

            matches!(class, Some("Audio/Source" | "Video/Source")) && state == Some("running")
        }))
    }
}

impl<S: System + Send + Sync> Sense for Capture<S> {
    fn look(&self) -> Found {
        self.held.get(|| Found::of(if self.is_mac { self.mac() } else { self.linux() }))
    }
}
