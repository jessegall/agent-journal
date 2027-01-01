//! A running service with its drivers and receivers, for one test.

// Each test file uses its own part of these helpers.
#![allow(dead_code)]

use serde_json::{Value, json};
use std::io::{self, BufRead, Read, Write};
use std::os::unix::net::{UnixListener, UnixStream};
use std::path::{Path, PathBuf};
use std::process::{Child, ChildStderr, Command, Stdio};
use std::thread::JoinHandle;

pub type Outcome<T = ()> = Result<T, Box<dyn std::error::Error>>;

const KEY: [u8; 32] = [6; 32];

/// The folders of one test and the service that runs over them.
pub struct Service {
    pub folder: PathBuf,
    pub recovery: PathBuf,
    child: Option<Child>,
    limits: (usize, usize),
}

impl Drop for Service {
    fn drop(&mut self) {
        self.kill();
        let _ = std::fs::remove_dir_all(&self.folder);
        let _ = std::fs::remove_dir_all(&self.recovery);
    }
}

impl Service {
    /// Starts a service with these limits, keeping its recovery files in the given folder.
    pub fn start(name: &str, recovery: Option<PathBuf>, limits: (usize, usize)) -> Outcome<Self> {
        let folder = std::env::temp_dir().join(format!("mc-{name}-{}", std::process::id()));
        std::fs::create_dir(&folder)?;
        std::fs::create_dir(folder.join("drivers"))?;
        std::fs::write(folder.join("key"), KEY)?;
        let recovery = recovery.unwrap_or_else(|| folder.join("recovery"));
        std::fs::create_dir(&recovery)?;
        let mut service = Self { folder, recovery, child: None, limits };
        service.run(limits)?;
        Ok(service)
    }

    /// Starts the program again over the same folders.
    pub fn run(&mut self, limits: (usize, usize)) -> Outcome {
        self.limits = limits;
        let mut child = Command::new(env!("CARGO_BIN_EXE_message-center"))
            .arg("serve")
            .env("MESSAGE_CENTER_HEALTH_PORT", "0")
            .env("MESSAGE_CENTER_CONTROL_SOCKET", self.folder.join("control"))
            .env("MESSAGE_CENTER_CONTROL_KEY_FILE", self.folder.join("key"))
            .env("MESSAGE_CENTER_DRIVER_FOLDER", self.folder.join("drivers"))
            .env("MESSAGE_CENTER_RECOVERY_FOLDER", &self.recovery)
            .env("MESSAGE_CENTER_SEGMENTS", limits.0.to_string())
            .env("MESSAGE_CENTER_STREAM_SEGMENTS", limits.1.to_string())
            .stdout(Stdio::piped())
            .stderr(Stdio::piped())
            .spawn()?;
        let mut ready = String::new();
        io::BufReader::new(child.stdout.take().ok_or("missing output")?).read_line(&mut ready)?;
        self.child = Some(child);
        if ready.trim() == "ready" { Ok(()) } else { Err("service did not start".into()) }
    }

    /// Ends the program without warning and gives what it wrote to its log.
    pub fn kill(&mut self) -> String {
        let Some(mut child) = self.child.take() else { return String::new() };
        let _ = child.kill();
        let _ = child.wait();
        let mut log = String::new();
        if let Some(mut errors) = child.stderr.take() as Option<ChildStderr> {
            let _ = errors.read_to_string(&mut log);
        }
        log
    }

    fn request(&self, value: &Value) -> Outcome<UnixStream> {
        let mut socket = UnixStream::connect(self.folder.join("control"))?;
        let signing = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, &KEY);
        socket.write_all(ring::hmac::sign(&signing, b"journal message center control").as_ref())?;
        let mut ready = [0; 6];
        socket.read_exact(&mut ready)?;
        let body = serde_json::to_vec(value)?;
        socket.write_all(&(body.len() as u32).to_be_bytes())?;
        socket.write_all(&body)?;
        Ok(socket)
    }

    /// Sends one request and gives the answer.
    pub fn call(&self, value: Value) -> Outcome<String> {
        let mut response = String::new();
        self.request(&value)?.read_to_string(&mut response)?;
        Ok(response)
    }

    /// Follows a new driver and writes these lines to it on a thread of its own.
    pub fn follow(
        &self,
        id: &str,
        lines: Vec<String>,
        closes: bool,
    ) -> Outcome<JoinHandle<io::Result<Option<UnixStream>>>> {
        let listener = UnixListener::bind(self.folder.join("drivers").join(id))?;
        assert_eq!(self.call(json!({"action":"follow","id":id}))?, "ok\n");
        let (mut driver, _) = listener.accept()?;
        Ok(std::thread::spawn(move || {
            for line in lines {
                driver.write_all(line.as_bytes())?;
            }
            Ok((!closes).then_some(driver))
        }))
    }

    /// Follows a driver that writes nothing until the test does.
    pub fn open(&self, id: &str) -> Outcome<UnixStream> {
        Ok(self.follow(id, Vec::new(), false)?.join().map_err(|_| "driver stopped")??.ok_or("driver closed")?)
    }

    pub fn subscribe(&self, id: &str) -> Outcome<Receiver> {
        // The place of an earlier receiver is free a moment after it is gone.
        loop {
            let mut socket = self.request(&json!({"action":"subscribe","id":id}))?;
            let mut answer = [0; 3];
            socket.read_exact(&mut answer)?;
            if &answer == b"ok\n" {
                return Ok(Receiver { socket, position: 0, bytes: Vec::new() });
            }
            if &answer != b"ref" {
                return Err("subscription cut off".into());
            }
            std::thread::yield_now();
        }
    }

    pub fn receipt(&self, id: &str, position: u64) -> Outcome {
        let answer = self.call(json!({"action":"receipt","id":id,"position":position}))?;
        if answer == "ok\n" { Ok(()) } else { Err(format!("receipt at {position} refused").into()) }
    }

    pub fn wait(&self, id: &str, position: u64) -> Outcome {
        assert_eq!(self.call(json!({"action":"wait","id":id,"position":position}))?, "ok\n");
        Ok(())
    }

    /// The numbers of the segments a stream has on disk.
    pub fn segments(&self, id: &str) -> Outcome<Vec<u64>> {
        segments(&self.recovery.join(id))
    }
}

pub fn segments(folder: &Path) -> Outcome<Vec<u64>> {
    let mut numbers = Vec::new();
    for entry in std::fs::read_dir(folder)? {
        if let Some(number) = entry?.file_name().to_str().and_then(|name| name.strip_prefix("segment-")) {
            numbers.push(u64::from_str_radix(number, 16)?);
        }
    }
    numbers.sort_unstable();
    Ok(numbers)
}

/// What one frame of a subscription says.
#[derive(Debug, PartialEq, Eq)]
pub enum Frame {
    /// Bytes of the answer, and whether a line ends with them.
    Bytes(bool),
    /// The stream ended: 2 as it should, 3 cut off.
    Ended(u8),
    /// What follows is not on disk.
    AtRisk,
}

/// A receiver that keeps what it got and checks that nothing is missing or comes twice.
pub struct Receiver {
    socket: UnixStream,
    pub position: u64,
    pub bytes: Vec<u8>,
}

impl Receiver {
    /// Starts after what was confirmed before.
    pub fn after(mut self, position: u64) -> Self {
        self.position = position;
        self
    }

    pub fn frame(&mut self) -> Outcome<Frame> {
        let mut head = [0; 13];
        self.socket.read_exact(&mut head)?;
        let length = u32::from_be_bytes(head[..4].try_into()?) as usize;
        let position = u64::from_be_bytes(head[4..12].try_into()?);
        let kind = head[12];
        let mut bytes = vec![0; length - 9];
        self.socket.read_exact(&mut bytes)?;
        if kind == 4 {
            return Ok(Frame::AtRisk);
        }
        if kind > 1 {
            return Ok(Frame::Ended(kind));
        }
        assert_eq!(position, self.position + bytes.len() as u64, "a gap or a repeat");
        self.position = position;
        self.bytes.extend_from_slice(&bytes);
        Ok(Frame::Bytes(kind == 1))
    }

    /// Reads on until a line ends at or past this position.
    pub fn line_past(&mut self, position: u64) -> Outcome {
        loop {
            match self.frame()? {
                Frame::Bytes(true) if self.position >= position => return Ok(()),
                Frame::Ended(_) => return Err("the stream ended early".into()),
                _ => {}
            }
        }
    }
}

/// Long lines that carry the recorded answers of both drivers, each with its own number.
pub fn answer(name: &str, total: usize) -> Vec<String> {
    let recorded = [
        include_str!("../../../../tests/Recordings/Drivers/claude-stream-json.jsonl"),
        include_str!("../../../../tests/Recordings/Drivers/codex-app-server.jsonl"),
    ]
    .concat();
    let text: String = recorded.chars().take(8 * 1024).collect();
    let mut lines = Vec::new();
    let mut length = 0;
    while length < total {
        let line = format!("{}\n", json!({"stream": name, "number": lines.len(), "recorded": text}));
        length += line.len();
        lines.push(line);
    }
    lines
}
