//! What the program asks of the system: the programs it starts, the start at login and which system it was built for.
//! Nothing here asks for the rights of an administrator.

use std::fs;
use std::path::{Path, PathBuf};
use std::process::Command;

/// The service file of a Mac.
const PLIST: &str = include_str!("../resources/login.plist.in");

/// The unit of a user on Linux.
const UNIT: &str = include_str!("../resources/login.service.in");

/// The name of the unit on Linux.
const UNIT_NAME: &str = "journal-machine.service";

/// The programs of the system.
pub trait System {
    /// Runs a program and gives what it printed; none when it is not there or failed.
    fn run(&self, program: &str, arguments: &[&str]) -> Option<String>;
}

/// The programs as they are installed.
pub struct Programs;

impl System for Programs {
    fn run(&self, program: &str, arguments: &[&str]) -> Option<String> {
        let done = Command::new(program).args(arguments).output().ok()?;

        done.status.success().then(|| String::from_utf8_lossy(&done.stdout).trim().to_owned())
    }
}

/// The folders the start at login is made from.
#[derive(Clone, Debug)]
pub struct Places {
    /// The home of the user.
    pub home: PathBuf,
    /// Where the settings of the user are.
    pub settings: PathBuf,
    /// Whether this is a Mac.
    pub is_mac: bool,
}

impl Places {
    /// The file that starts the program at login.
    pub fn service(&self) -> PathBuf {
        if self.is_mac {
            self.home.join("Library/LaunchAgents/nl.agent-journal.machine.plist")
        } else {
            self.settings.join("systemd/user").join(UNIT_NAME)
        }
    }
}

/// Why the machine does not start the program at login.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum NoStart {
    /// This system has no way the program knows.
    Unsupported,
    /// The service could not be set up.
    Failed,
}

/// Writes the service and starts it.
pub fn start_at_login(system: &impl System, places: &Places, program: &Path) -> Result<(), NoStart> {
    if !places.is_mac {
        system.run("systemctl", &["--user", "show-environment"]).ok_or(NoStart::Unsupported)?;
    }

    let service = places.service();
    let path = service.to_str().ok_or(NoStart::Failed)?;
    let template = if places.is_mac { PLIST } else { UNIT };
    let text = template
        .replace("{{program}}", &escaped(program, places.is_mac)?)
        .replace("{{settings}}", &escaped(&places.settings, places.is_mac)?);
    let folder = service.parent().ok_or(NoStart::Failed)?;

    fs::create_dir_all(folder).and_then(|()| fs::write(&service, text)).map_err(|_| NoStart::Failed)?;

    let started = if places.is_mac {
        // Loading a service that is loaded already fails, so it is unloaded first.
        system.run("launchctl", &["unload", path]);
        system.run("launchctl", &["load", "-w", path])
    } else {
        system
            .run("systemctl", &["--user", "daemon-reload"])
            .and_then(|_| system.run("systemctl", &["--user", "enable", UNIT_NAME]))
            .and_then(|_| system.run("systemctl", &["--user", "restart", UNIT_NAME]))
    };

    started.map(|_| ()).ok_or(NoStart::Failed)
}

/// Takes the service away, when there is one.
pub fn stop_at_login(system: &impl System, places: &Places) {
    let service = places.service();
    let Some(path) = service.to_str().filter(|_| service.exists()) else { return };

    if places.is_mac {
        system.run("launchctl", &["unload", "-w", path]);
    } else {
        system.run("systemctl", &["--user", "disable", "--now", UNIT_NAME]);
    }

    fs::remove_file(&service).ok();
}

/// A path as it stands in the service file, refused when it holds a line end or another control character.
fn escaped(path: &Path, is_mac: bool) -> Result<String, NoStart> {
    let text = path.to_str().filter(|text| !text.chars().any(char::is_control)).ok_or(NoStart::Failed)?;

    Ok(if is_mac {
        text.replace('&', "&amp;").replace('<', "&lt;").replace('>', "&gt;")
    } else {
        text.replace('\\', "\\\\").replace('"', "\\\"").replace('%', "%%").replace('$', "$$")
    })
}

/// The system this program was built for; none for one it is not made for.
pub fn system_built_for() -> Option<wire::System> {
    match (std::env::consts::OS, std::env::consts::ARCH) {
        ("macos", "aarch64") => Some(wire::System::MacArm),
        ("macos", "x86_64") => Some(wire::System::MacIntel),
        ("linux", "aarch64") => Some(wire::System::LinuxArm),
        ("linux", "x86_64") => Some(wire::System::LinuxIntel),
        _ => None,
    }
}
