//! Measures the running message center with recorded driver streams.

use ring::rand::SecureRandom;
use ring::{hmac, rand};
use serde_json::{Value, json};
use std::io::{self, BufRead, Read, Write};
use std::os::unix::fs::{OpenOptionsExt, PermissionsExt};
use std::os::unix::net::{UnixListener, UnixStream};
use std::path::{Path, PathBuf};
use std::process::{Child, Command, Stdio};

fn main() -> io::Result<()> {
    let fixtures = PathBuf::from(std::env::args_os().nth(1).ok_or_else(|| io::Error::other("missing recordings"))?);
    let claude = recording(&fixtures.join("claude-stream-json.jsonl"))?;
    let codex = recording(&fixtures.join("codex-app-server.jsonl"))?;
    for count in [0, 1, 3, 40] {
        measure(count, &claude, &codex)?;
    }
    Ok(())
}

/// Reads the made-up output events of one driver recording.
fn recording(path: &Path) -> io::Result<Vec<String>> {
    let text = std::fs::read_to_string(path)?;
    let mut lines = Vec::new();
    for line in text.lines() {
        let value: Value = serde_json::from_str(line).map_err(io::Error::other)?;
        if value.get("direction").and_then(Value::as_str) == Some("out") {
            lines.push(value.get("line").and_then(Value::as_str).ok_or(io::ErrorKind::InvalidData)?.to_owned());
        }
    }
    if lines.len() < 2 {
        return Err(io::ErrorKind::InvalidData.into());
    }
    Ok(lines)
}

/// Stops only the service this trial started and removes its temporary files.
struct Trial {
    child: Child,
    folder: PathBuf,
}

impl Drop for Trial {
    fn drop(&mut self) {
        let _ = self.child.kill();
        let _ = self.child.wait();
        let _ = std::fs::remove_dir_all(&self.folder);
    }
}

/// Measures one service at the durable halfway point of every stream.
fn measure(count: usize, claude: &[String], codex: &[String]) -> io::Result<()> {
    let folder = std::env::temp_dir().join(format!("message-center-measure-{}-{count}", std::process::id()));
    std::fs::create_dir(&folder)?;
    std::fs::set_permissions(&folder, std::fs::Permissions::from_mode(0o700))?;
    let drivers = folder.join("drivers");
    let recovery = folder.join("recovery");
    std::fs::create_dir(&drivers)?;
    std::fs::create_dir(&recovery)?;
    let key = folder.join("control-key");
    let mut secret = [0; 32];
    rand::SystemRandom::new().fill(&mut secret).map_err(|_| io::ErrorKind::Other)?;
    let mut key_file = std::fs::OpenOptions::new().write(true).create_new(true).mode(0o600).open(&key)?;
    key_file.write_all(&secret)?;
    let socket = folder.join("control");
    let program = std::env::current_exe()?.with_file_name("message-center");
    let child = Command::new(program)
        .arg("serve")
        .env("MESSAGE_CENTER_HEALTH_PORT", "0")
        .env("MESSAGE_CENTER_CONTROL_SOCKET", &socket)
        .env("MESSAGE_CENTER_CONTROL_KEY_FILE", &key)
        .env("MESSAGE_CENTER_DRIVER_FOLDER", &drivers)
        .env("MESSAGE_CENTER_RECOVERY_FOLDER", &recovery)
        .stdout(Stdio::piped())
        .spawn()?;
    let mut trial = Trial { child, folder };
    let output = trial.child.stdout.take().ok_or_else(|| io::Error::other("missing service output"))?;
    let mut output = io::BufReader::new(output);
    let mut ready = String::new();
    output.read_line(&mut ready)?;
    if ready.trim() != "ready" {
        return Err(io::Error::other("service did not start"));
    }
    let mut open = Vec::new();
    for index in 0..count {
        let id = format!("stream-{index}");
        let listener = UnixListener::bind(drivers.join(&id))?;
        call(&socket, &secret, json!({"action":"follow","id":id}))?;
        let (mut driver, _) = listener.accept()?;
        let lines = if index % 2 == 0 { claude } else { codex };
        let half = lines.len() / 2;
        let mut receiver = request(&socket, &secret, json!({"action":"subscribe","id":id}))?;
        let mut accepted = [0; 3];
        receiver.read_exact(&mut accepted)?;
        if &accepted != b"ok\n" {
            return Err(io::Error::other("subscription refused"));
        }
        let mut position = 0u64;
        for line in lines.iter().take(half) {
            driver.write_all(line.as_bytes())?;
            driver.write_all(b"\n")?;
            position += line.len() as u64 + 1;
            let mut received = Vec::new();
            loop {
                let mut size = [0; 4];
                receiver.read_exact(&mut size)?;
                let size = u32::from_be_bytes(size) as usize;
                if !(10..=message_center::FRAGMENT_BYTES + 9).contains(&size) {
                    return Err(io::ErrorKind::InvalidData.into());
                }
                let mut end = [0; 8];
                receiver.read_exact(&mut end)?;
                let mut complete = [0; 1];
                receiver.read_exact(&mut complete)?;
                let mut bytes = vec![0; size - 9];
                receiver.read_exact(&mut bytes)?;
                received.extend_from_slice(&bytes);
                if complete == [1] {
                    if u64::from_be_bytes(end) != position {
                        return Err(io::ErrorKind::InvalidData.into());
                    }
                    break;
                }
                if complete != [0] {
                    return Err(io::ErrorKind::InvalidData.into());
                }
            }
            if received.pop() != Some(b'\n') {
                return Err(io::ErrorKind::InvalidData.into());
            }
            if received != line.as_bytes() {
                return Err(io::ErrorKind::InvalidData.into());
            }
        }
        call(&socket, &secret, json!({"action":"wait","id":id,"position":position}))?;
        call(&socket, &secret, json!({"action":"receipt","id":id,"position":position}))?;
        open.push((id, driver, receiver));
    }
    let (resident, peak) = memory(trial.child.id())?;
    println!("answers={count} resident_kib={resident} peak_kib={peak}");
    for (id, _, _) in &open {
        call(&socket, &secret, json!({"action":"stop","id":id}))?;
    }
    trial.child.kill()?;
    trial.child.wait()?;
    Ok(())
}

/// Sends one authenticated request and leaves its connection open for its response.
fn request(path: &Path, secret: &[u8; 32], value: Value) -> io::Result<UnixStream> {
    let mut socket = UnixStream::connect(path)?;
    let key = hmac::Key::new(hmac::HMAC_SHA256, secret);
    socket.write_all(hmac::sign(&key, b"journal message center control").as_ref())?;
    let mut ready = [0; 6];
    socket.read_exact(&mut ready)?;
    if &ready != b"ready\n" {
        return Err(io::Error::other("control refused"));
    }
    let body = serde_json::to_vec(&value).map_err(io::Error::other)?;
    socket.write_all(&(body.len() as u32).to_be_bytes())?;
    socket.write_all(&body)?;
    Ok(socket)
}

/// Sends one control action and requires its acknowledgment.
fn call(path: &Path, secret: &[u8; 32], value: Value) -> io::Result<()> {
    let mut socket = request(path, secret, value)?;
    let mut response = String::new();
    socket.read_to_string(&mut response)?;
    if response == "ok\n" { Ok(()) } else { Err(io::Error::other("control refused")) }
}

/// Reads the current and highest resident sizes from the trial process.
fn memory(pid: u32) -> io::Result<(u64, u64)> {
    let status = std::fs::read_to_string(format!("/proc/{pid}/status"))?;
    let mut resident = None;
    let mut peak = None;
    for line in status.lines() {
        if let Some(value) = line.strip_prefix("VmRSS:") {
            resident = value.split_whitespace().next().and_then(|v| v.parse().ok());
        }
        if let Some(value) = line.strip_prefix("VmHWM:") {
            peak = value.split_whitespace().next().and_then(|v| v.parse().ok());
        }
    }
    Ok((resident.ok_or(io::ErrorKind::InvalidData)?, peak.ok_or(io::ErrorKind::InvalidData)?))
}
