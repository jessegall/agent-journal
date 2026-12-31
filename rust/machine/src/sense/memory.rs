//! How much memory is free, and whether it is short.
//!
//! Where Docker has less room than the machine, as inside its own virtual machine, what is free is no more than its
//! total less what its containers use now. When Docker does not say both, how much is free is not known.

use std::fs;
use std::io::{Read as _, Write as _};
use std::os::unix::net::UnixStream;
use std::path::{Path, PathBuf};
use std::sync::Arc;
use std::time::Duration;

use serde_json::Value;

use super::{Found, Gauge, Held, Sense, Setup};
use crate::System;

/// How long Docker has to answer.
const PATIENCE: Duration = Duration::from_secs(3);

/// Where the program `docker` is looked for: a program started at login is given few folders to find it in.
const DOCKER_PROGRAMS: [&str; 3] = ["docker", "/usr/local/bin/docker", "/opt/homebrew/bin/docker"];

/// The share of the last ten seconds in which everything waited for memory, from which it is short.
const MOST_PRESSURE: f64 = 1.0;

/// The sense of memory.
pub struct Memory<S> {
    system: Arc<S>,
    is_mac: bool,
    root: PathBuf,
    docker: Option<PathBuf>,
    run_bytes: u64,
    held: Held<(Found, Option<u64>)>,
}

impl<S: System + Send + Sync> Memory<S> {
    /// The sense of this machine.
    pub fn new(system: Arc<S>, setup: &Setup) -> Self {
        Self {
            system,
            is_mac: setup.is_mac,
            root: setup.root.clone(),
            docker: setup.docker.clone(),
            run_bytes: setup.run_memory_bytes,
            held: Held::default(),
        }
    }

    fn read(&self) -> (Found, Option<u64>) {
        self.held.get(|| {
            let host = if self.is_mac { self.mac_free() } else { self.linux_free() };
            let free = match &self.docker {
                Some(socket) => host.and_then(|host| Some(host.min(self.docker_room(socket)?))),
                None => host,
            };
            let pressed = if self.is_mac { self.mac_pressed() } else { Some(self.linux_pressed()) };
            let short = pressed.zip(free).map(|(pressed, free)| pressed || free < self.run_bytes);

            (Found::of(short), free)
        })
    }

    /// The total of Docker less what all its containers use, asked in one program for them all.
    fn docker_room(&self, socket: &Path) -> Option<u64> {
        let total = docker_total(socket)?;
        let at = format!("unix://{}", socket.to_str()?);
        let arguments = ["-H", &at, "stats", "--no-stream", "--format", "{{.MemUsage}}"];
        let printed = DOCKER_PROGRAMS.iter().find_map(|docker| self.system.run(docker, &arguments))?;
        let used = printed.lines().try_fold(0_u64, |used, line| Some(used.saturating_add(used_bytes(line)?)))?;

        Some(total.saturating_sub(used))
    }

    /// Free, speculative and inactive pages: the last are an estimate of what the Mac gives back when asked.
    fn mac_free(&self) -> Option<u64> {
        let printed = self.system.run("vm_stat", &[])?;
        let (_, after) = printed.split_once("page size of ")?;
        let page: u64 = after.split_whitespace().next()?.parse().ok()?;
        let mut pages: u64 = 0;

        for name in ["Pages free:", "Pages speculative:", "Pages inactive:"] {
            let line = printed.lines().find_map(|line| line.strip_prefix(name))?;

            pages = pages.saturating_add(line.trim().trim_end_matches('.').parse().ok()?);
        }

        pages.checked_mul(page)
    }

    /// Whether the Mac itself says memory presses: 1 is normal, 2 a warning and 4 critical.
    fn mac_pressed(&self) -> Option<bool> {
        match self.system.run("sysctl", &["-n", "kern.memorystatus_vm_pressure_level"])?.as_str() {
            "1" => Some(false),
            "2" | "4" => Some(true),
            _ => None,
        }
    }

    /// What Linux says is available, and no more than what the limit of this container leaves.
    fn linux_free(&self) -> Option<u64> {
        let meminfo = fs::read_to_string(self.root.join("proc/meminfo")).ok()?;
        let line = meminfo.lines().find_map(|line| line.strip_prefix("MemAvailable:"))?;
        let kilobytes: u64 = line.trim().strip_suffix("kB")?.trim().parse().ok()?;
        let available = kilobytes.checked_mul(1024)?;
        let number = |file: &str| fs::read_to_string(self.root.join(file)).ok()?.trim().parse::<u64>().ok();
        let left = number("sys/fs/cgroup/memory.max")
            .zip(number("sys/fs/cgroup/memory.current"))
            .map(|(most, used)| most.saturating_sub(used));

        Some(left.map_or(available, |left| available.min(left)))
    }

    /// A kernel without pressure counts says nothing against the machine.
    fn linux_pressed(&self) -> bool {
        let Ok(pressure) = fs::read_to_string(self.root.join("proc/pressure/memory")) else { return false };
        let full = pressure.lines().find_map(|line| line.strip_prefix("full avg10="));

        full.and_then(|rest| rest.split_whitespace().next()?.parse::<f64>().ok())
            .is_some_and(|share| share > MOST_PRESSURE)
    }
}

/// The bytes a container uses, from a line such as `199.5MiB / 9.792GiB`.
fn used_bytes(line: &str) -> Option<u64> {
    let used = line.split_once('/')?.0.trim();
    let unit_at = used.find(|sign: char| sign.is_ascii_alphabetic())?;
    let (number, unit) = used.split_at_checked(unit_at)?;
    let size: u64 = match unit {
        "B" => 1,
        "KiB" => 1 << 10,
        "MiB" => 1 << 20,
        "GiB" => 1 << 30,
        "TiB" => 1 << 40,
        _ => return None,
    };
    let number: f64 = number.parse().ok()?;

    (number.is_finite() && number >= 0.0).then_some((number * size as f64) as u64)
}

/// All the memory Docker has, asked at its socket; none when it does not say.
fn docker_total(socket: &Path) -> Option<u64> {
    let mut stream = UnixStream::connect(socket).ok()?;

    stream.set_read_timeout(Some(PATIENCE)).ok()?;
    stream.set_write_timeout(Some(PATIENCE)).ok()?;
    // HTTP/1.0 has the answer come whole, without chunks, and closes after it.
    stream.write_all(b"GET /info HTTP/1.0\r\nHost: docker\r\n\r\n").ok()?;

    let mut answer = Vec::new();
    stream.take(1 << 20).read_to_end(&mut answer).ok()?;

    let answer = String::from_utf8(answer).ok()?;
    let (head, body) = answer.split_once("\r\n\r\n")?;

    head.split_whitespace().nth(1).filter(|status| *status == "200")?;

    serde_json::from_str::<Value>(body).ok()?.get("MemTotal")?.as_u64()
}

impl<S: System + Send + Sync> Sense for Memory<S> {
    fn look(&self) -> Found {
        self.read().0
    }
}

impl<S: System + Send + Sync> Gauge for Memory<S> {
    fn free_bytes(&self) -> Option<u64> {
        self.read().1
    }
}
