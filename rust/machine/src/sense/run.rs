//! The programs a sense asks, none of which is waited for without end.

use std::io::Read as _;
use std::process::{Command, Stdio};
use std::sync::mpsc;
use std::thread;
use std::time::Duration;

use crate::System;

/// The most a program may print.
const MOST_BYTES: u64 = 4 << 20;

/// The programs as they are installed, each given up after a while.
#[derive(Clone, Copy, Debug)]
pub struct Bounded {
    /// How long a program has to answer.
    pub patience: Duration,
}

impl Default for Bounded {
    fn default() -> Self {
        Self { patience: Duration::from_secs(8) }
    }
}

impl System for Bounded {
    fn run(&self, program: &str, arguments: &[&str]) -> Option<String> {
        let mut child = Command::new(program)
            .args(arguments)
            .env("LC_ALL", "C")
            .stdin(Stdio::null())
            .stdout(Stdio::piped())
            .stderr(Stdio::null())
            .spawn()
            .ok()?;
        let printed = child.stdout.take();
        let (done, waiting) = mpsc::channel();

        thread::spawn(move || {
            let mut bytes = Vec::new();
            let read = printed.map(|printed| printed.take(MOST_BYTES).read_to_end(&mut bytes));

            done.send(matches!(read, Some(Ok(_))).then_some(bytes)).ok();
        });

        let Ok(Some(bytes)) = waiting.recv_timeout(self.patience) else {
            child.kill().ok();
            child.wait().ok();

            return None;
        };

        child.wait().ok()?.success().then(|| String::from_utf8_lossy(&bytes).trim().to_owned())
    }
}
