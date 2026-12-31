//! What the machine can tell of itself, with made-up answers of the programs, files and Docker for each state.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

use std::fs;
use std::io::{Read as _, Write as _};
use std::os::unix::net::UnixListener;
use std::path::{Path, PathBuf};
use std::sync::{Arc, Mutex};
use std::thread;
use std::time::{Duration, SystemTime, UNIX_EPOCH};

use journal_machine::System;
use journal_machine::sense::{Bounded, Found, Gauge, Sense, Senses, Setup, Told};

const GIGABYTE: u64 = 1 << 30;

/// Answers each program by its name and first argument, and keeps what was started. One without an answer failed.
#[derive(Default)]
struct Made {
    answers: Vec<(&'static str, String)>,
    started: Mutex<Vec<String>>,
}

impl Made {
    fn new(answers: &[(&'static str, &str)]) -> Arc<Self> {
        let answers = answers.iter().map(|(command, answer)| (*command, (*answer).to_owned())).collect();

        Arc::new(Self { answers, ..Self::default() })
    }

    fn started(&self) -> usize {
        self.started.lock().unwrap().len()
    }
}

impl System for Made {
    fn run(&self, program: &str, arguments: &[&str]) -> Option<String> {
        let command = format!("{program} {}", arguments.join(" "));

        self.started.lock().unwrap().push(command.clone());

        self.answers.iter().find(|(known, _)| command.starts_with(known)).map(|(_, answer)| answer.clone())
    }
}

/// A folder of its own, gone at the end of the test.
struct Root(PathBuf);

impl Root {
    fn new(name: &str) -> Self {
        let path = std::env::temp_dir().join(format!("sense-{name}-{}", std::process::id()));

        fs::create_dir_all(&path).unwrap();

        Self(path)
    }

    fn write(&self, file: &str, text: &str) {
        let path = self.0.join(file);

        fs::create_dir_all(path.parent().unwrap()).unwrap();
        fs::write(path, text).unwrap();
    }
}

impl Drop for Root {
    fn drop(&mut self) {
        fs::remove_dir_all(&self.0).ok();
    }
}

fn setup(is_mac: bool, root: &Path) -> Setup {
    Setup {
        is_mac,
        is_unattended: false,
        root: root.to_owned(),
        disk_at: PathBuf::from("/runs"),
        docker: None,
        run_memory_bytes: 2 * GIGABYTE,
        run_disk_bytes: 5 * GIGABYTE,
    }
}

fn of(made: &Arc<Made>, setup: &Setup) -> Senses {
    Senses::of(made.clone(), setup)
}

fn mac(answers: &[(&'static str, &str)]) -> Senses {
    of(&Made::new(answers), &setup(true, Path::new("/nowhere")))
}

fn linux(answers: &[(&'static str, &str)]) -> Senses {
    of(&Made::new(answers), &setup(false, Path::new("/nowhere")))
}

#[test]
fn what_is_not_known_counts_as_busy() {
    assert!(Found::NotKnown.keeps_off());
    assert!(Found::Busy.keeps_off());
    assert!(!Found::Free.keeps_off());
    assert_eq!(Told::of(Found::Busy).look(), Found::Busy);
    assert_eq!(Told { found: Found::Free, free_bytes: Some(7) }.free_bytes(), Some(7));
}

#[test]
fn every_sense_of_a_system_that_answers_nothing_does_not_know() {
    for senses in [mac(&[]), linux(&[])] {
        assert_eq!(senses.input.look(), Found::NotKnown);
        assert_eq!(senses.capture.look(), Found::NotKnown);
        assert_eq!(senses.sleep.look(), Found::NotKnown);
        assert_eq!(senses.memory.look(), Found::NotKnown);
        assert_eq!(senses.disk.look(), Found::NotKnown);
        assert_eq!(senses.memory.free_bytes(), None);
        assert_eq!(senses.disk.free_bytes(), None);
    }
}

#[test]
fn a_mac_with_input_in_the_last_two_minutes_is_used() {
    let idle = |nanoseconds: &str| mac(&[("ioreg -r -c IOHIDSystem", nanoseconds)]).input.look();

    assert_eq!(idle("\"HIDIdleTime\" = 119999999999"), Found::Busy);
    assert_eq!(idle("\"HIDIdleTime\" = 120000000000"), Found::Free);
    assert_eq!(idle("\"HIDIdleTime\" = soon"), Found::NotKnown);
    assert_eq!(idle(""), Found::NotKnown);
}

#[test]
fn linux_is_used_while_one_interactive_session_is() {
    let input = |shown: &str| {
        linux(&[("loginctl list-sessions", "1 1000 ada\n2 1000 ada"), ("loginctl show-session", shown)]).input.look()
    };
    let session = |class: &str, kind: &str, hint: &str, since: u64| {
        format!("Class={class}\nType={kind}\nIdleHint={hint}\nIdleSinceHint={since}")
    };
    let now = SystemTime::now().duration_since(UNIX_EPOCH).unwrap().as_micros() as u64;
    let idle = session("user", "wayland", "yes", now - 600_000_000);
    let service = session("manager", "unspecified", "no", 0);

    assert_eq!(input(&format!("{idle}\n\n{service}")), Found::Free);
    assert_eq!(input(&format!("{idle}\n\n{}", session("user", "tty", "no", 0))), Found::Busy);
    assert_eq!(input(&format!("{idle}\n\n{}", session("user", "x11", "yes", now))), Found::Busy);
    assert_eq!(input(&idle), Found::NotKnown);
    assert_eq!(input(&format!("{idle}\n\nClass=user")), Found::NotKnown);
    assert_eq!(linux(&[("loginctl list-sessions", "")]).input.look(), Found::Free);
}

#[test]
fn an_unattended_linux_is_used_as_soon_as_somebody_has_a_session() {
    let idle = "Class=user\nType=tty\nIdleHint=yes\nIdleSinceHint=1";
    let made = Made::new(&[("loginctl list-sessions", "1 1000 ada"), ("loginctl show-session", idle)]);
    let senses = of(&made, &Setup { is_unattended: true, ..setup(false, Path::new("/nowhere")) });

    assert_eq!(senses.input.look(), Found::Busy);
    assert_eq!(senses.capture.look(), Found::Free);
}

#[test]
fn a_mac_is_in_a_call_while_sound_comes_in_or_a_camera_runs() {
    let capture = |listed: &str| mac(&[("pmset -g assertions", listed)]).capture.look();
    let head = "Assertion status system-wide:\n";

    assert_eq!(capture(&format!("{head}  Resources: audio-out Speakers")), Found::Free);
    assert_eq!(capture(&format!("{head}  Resources: audio-in Microphone")), Found::Busy);
    assert_eq!(capture(&format!("{head}  pid 4(cameracaptured): held")), Found::Busy);
    assert_eq!(capture("something else"), Found::NotKnown);
}

#[test]
fn linux_is_in_a_call_while_a_source_of_pipewire_runs() {
    let capture = |objects: &str| linux(&[("pw-dump", objects)]).capture.look();
    let node =
        |class: &str, state: &str| format!(r#"[{{"info":{{"state":"{state}","props":{{"media.class":"{class}"}}}}}}]"#);

    assert_eq!(capture(&node("Audio/Source", "running")), Found::Busy);
    assert_eq!(capture(&node("Video/Source", "running")), Found::Busy);
    assert_eq!(capture(&node("Audio/Source", "suspended")), Found::Free);
    assert_eq!(capture(&node("Audio/Sink", "running")), Found::Free);
    assert_eq!(capture("[]"), Found::NotKnown);
    assert_eq!(capture("no"), Found::NotKnown);
}

#[test]
fn a_mac_sleeps_in_a_wake_without_a_screen_or_with_a_lid_that_puts_it_to_sleep() {
    let sleep = |capabilities: &str, lid: &str| {
        let state = format!("Current System Capabilities are: {capabilities}\nCurrent Power State: 4");

        mac(&[("pmset -g systemstate", &state), ("ioreg -r -k AppleClamshellState", lid)]).sleep.look()
    };
    let lid = |closed: &str, sleeps: &str| {
        format!("\"AppleClamshellCausesSleep\" = {sleeps}\n\"AppleClamshellState\" = {closed}")
    };

    assert_eq!(sleep("CPU Graphics Audio", &lid("No", "Yes")), Found::Free);
    assert_eq!(sleep("CPU Graphics Audio", &lid("Yes", "No")), Found::Free);
    assert_eq!(sleep("CPU Graphics Audio", &lid("Yes", "Yes")), Found::Busy);
    assert_eq!(sleep("CPU Network", &lid("No", "Yes")), Found::Busy);
    assert_eq!(sleep("CPU Graphics", ""), Found::Free);
    assert_eq!(mac(&[("pmset -g systemstate", "odd")]).sleep.look(), Found::NotKnown);
}

#[test]
fn linux_sleeps_once_logind_prepares_for_it() {
    let sleep = |answer: &str| linux(&[("busctl get-property", answer)]).sleep.look();

    assert_eq!(sleep("b false\nb false"), Found::Free);
    assert_eq!(sleep("b true\nb false"), Found::Busy);
    assert_eq!(sleep("b false\nb true"), Found::Busy);
    assert_eq!(sleep("b false"), Found::NotKnown);
}

const PAGES: &str = "Mach Virtual Memory Statistics: (page size of 16384 bytes)\n\
    Pages free:   100000.\nPages speculative:  10000.\nPages inactive:  100000.";

#[test]
fn a_mac_is_short_of_memory_when_it_says_so_or_too_little_is_free() {
    let memory = |pressure: &str, pages: &str| {
        let senses = mac(&[("vm_stat", pages), ("sysctl -n kern.memorystatus", pressure)]);

        (senses.memory.look(), senses.memory.free_bytes())
    };
    let free = 210_000 * 16_384;

    assert_eq!(memory("1", PAGES), (Found::Free, Some(free)));
    assert_eq!(memory("4", PAGES), (Found::Busy, Some(free)));
    assert_eq!(memory("7", PAGES), (Found::NotKnown, Some(free)));
    assert_eq!(memory("1", &PAGES.replace("100000", "1000")).0, Found::Busy);
    assert_eq!(memory("1", "nothing"), (Found::NotKnown, None));
}

#[test]
fn linux_reads_what_is_available_the_limit_of_its_container_and_the_pressure() {
    let root = Root::new("linux-memory");
    let memory = || {
        let senses = of(&Made::new(&[]), &setup(false, &root.0));

        (senses.memory.look(), senses.memory.free_bytes())
    };

    root.write("proc/meminfo", "MemTotal: 16777216 kB\nMemAvailable:  8388608 kB\n");
    assert_eq!(memory(), (Found::Free, Some(8 * GIGABYTE)));

    root.write("proc/pressure/memory", "some avg10=40.00 avg60=0\nfull avg10=0.50 avg60=0\n");
    assert_eq!(memory().0, Found::Free);

    root.write("proc/pressure/memory", "full avg10=5.00 avg60=0\n");
    assert_eq!(memory().0, Found::Busy);

    root.write("proc/pressure/memory", "full avg10=0.00\n");
    root.write("sys/fs/cgroup/memory.max", &(4 * GIGABYTE).to_string());
    root.write("sys/fs/cgroup/memory.current", &(3 * GIGABYTE).to_string());
    assert_eq!(memory(), (Found::Busy, Some(GIGABYTE)));

    root.write("sys/fs/cgroup/memory.max", "max");
    assert_eq!(memory(), (Found::Free, Some(8 * GIGABYTE)));
}

#[test]
fn a_linux_without_a_mains_supply_is_on_battery_while_its_own_battery_runs_down() {
    let root = Root::new("linux-power");
    let power = || of(&Made::new(&[]), &setup(false, &root.0)).power.look();

    root.write("sys/class/power_supply/mouse/type", "Battery\n");
    root.write("sys/class/power_supply/mouse/scope", "Device\n");
    root.write("sys/class/power_supply/mouse/status", "Discharging\n");
    assert_eq!(power(), Found::Free);

    root.write("sys/class/power_supply/BAT0/type", "Battery\n");
    root.write("sys/class/power_supply/BAT0/status", "Charging\n");
    assert_eq!(power(), Found::Free);

    root.write("sys/class/power_supply/BAT0/status", "Discharging\n");
    assert_eq!(power(), Found::Busy);

    root.write("sys/class/power_supply/AC/type", "Mains\n");
    root.write("sys/class/power_supply/AC/online", "1\n");
    assert_eq!(power(), Found::Free);
}

/// A Docker that answers one request with this.
fn docker(socket: &Path, answer: &'static str) {
    let listener = UnixListener::bind(socket).unwrap();

    thread::spawn(move || {
        let (mut stream, _) = listener.accept().unwrap();

        assert!(stream.read(&mut [0; 1024]).unwrap() > 0);
        stream.write_all(answer.as_bytes()).unwrap();
    });
}

#[test]
fn memory_is_no_more_than_docker_has_left_and_unknown_when_docker_does_not_say() {
    let root = Root::new("docker");
    let free = |name: &str, answer: Option<&'static str>, containers: Option<&str>| {
        let socket = root.0.join(name);

        if let Some(answer) = answer {
            docker(&socket, answer);
        }

        let mut answers = vec![("vm_stat", PAGES), ("sysctl -n kern.memorystatus", "1")];
        answers.extend(containers.map(|listed| ("docker -H unix://", listed)));

        let setup = Setup { docker: Some(socket), ..setup(true, &root.0) };

        of(&Made::new(&answers), &setup).memory.free_bytes()
    };
    let small = Some("HTTP/1.0 200 OK\r\n\r\n{\"MemTotal\":4294967296}");
    let large = Some("HTTP/1.0 200 OK\r\n\r\n{\"MemTotal\":1099511627776}");
    let used = "1.5GiB / 4GiB\n512MiB / 512MiB\n1024KiB / 4GiB";

    let tiny = Some("HTTP/1.0 200 OK\r\n\r\n{\"MemTotal\":1073741824}");

    assert_eq!(free("a", tiny, Some("")), Some(GIGABYTE));
    assert_eq!(free("b", small, Some(used)), Some(2 * GIGABYTE - (1 << 20)));
    assert_eq!(free("c", large, Some(used)), Some(210_000 * 16_384));
    assert_eq!(free("d", small, Some("-- / --")), None);
    assert_eq!(free("e", small, None), None);
    assert_eq!(free("f", Some("HTTP/1.0 500 Broken\r\n\r\n{}"), Some("")), None);
    assert_eq!(free("g", None, Some("")), None);
}

#[test]
fn disk_is_short_when_less_than_a_run_takes_is_available() {
    let disk = |printed: &str| {
        let senses = mac(&[("df -P -k /runs", printed)]);

        (senses.disk.look(), senses.disk.free_bytes())
    };
    let head = "Filesystem 1024-blocks Used Available Capacity Mounted on";

    assert_eq!(
        disk(&format!("{head}\n/dev/disk3s5 900 100 10485760 2% /Volumes/My Disk")),
        (Found::Free, Some(10 * GIGABYTE))
    );
    assert_eq!(disk(&format!("{head}\nmap auto home 900 100 1024 99% /home")), (Found::Busy, Some(1 << 20)));
    assert_eq!(disk(head), (Found::NotKnown, None));
}

#[test]
fn nothing_starts_until_somebody_looks_and_many_looks_at_once_start_each_program_once() {
    let made = Made::new(&[("ioreg -r -c IOHIDSystem", "\"HIDIdleTime\" = 1"), ("df", "a\nb 1 1 1 1% /")]);
    let senses = of(&made, &setup(true, Path::new("/nowhere")));

    assert_eq!(made.started(), 0);

    for _ in 0..10 {
        senses.input.look();
        senses.disk.look();
        senses.disk.free_bytes();
    }

    assert_eq!(made.started(), 2);
}

#[test]
fn a_linux_inside_windows_does_not_know_what_is_done_at_windows() {
    let root = Root::new("guest");

    root.write("proc/version", "Linux version 5.15.0-microsoft-standard-WSL2");

    let made = Made::new(&[("loginctl list-sessions", "")]);
    let senses = of(&made, &setup(false, &root.0));

    assert_eq!(senses.input.look(), Found::NotKnown);
    assert_eq!(senses.capture.look(), Found::NotKnown);
    assert_eq!(senses.sleep.look(), Found::NotKnown);
    assert_eq!(made.started(), 0);
}

#[test]
fn a_program_gives_what_it_printed_and_nothing_when_it_fails_or_hangs() {
    let system = Bounded { patience: Duration::from_millis(500) };

    assert_eq!(system.run("sh", &["-c", "echo yes"]), Some("yes".to_owned()));
    assert_eq!(system.run("sh", &["-c", "echo yes; exit 1"]), None);
    assert_eq!(system.run("no-such-program", &[]), None);
    // It would not end by itself: it reads a pipe that stays open.
    assert_eq!(system.run("tail", &["-f", "/dev/null"]), None);
}
