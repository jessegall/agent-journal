//! The program a machine runs for one journal: `status`, `allow`, `remove`, `run`, and `meet` for the script of a line.

use std::io;
use std::path::{Path, PathBuf};
use std::process::ExitCode;

use journal_machine::control::{self, Word};
use journal_machine::meeting::{self, Ended, Line, Notice, Running, Window};
use journal_machine::{
    Allowed, Call, Calls, Clock, DockerAt, Folder, Journal, Keeper, MachineKey, NoStart, Places, Programs, System,
    Transport, Unreachable, Unsafe, now, start_at_login, stop_at_login,
};
use wire::Docker;

/// Where the script of a line puts the code, so no list of programs shows it.
const CODE: &str = "JOURNAL_MACHINE_CODE";

type Terminal = Window<io::StdinLock<'static>, io::Stdout>;

/// The way to the journal, whose WebSocket and HTTP/2 are not built in yet: it reaches nothing.
struct NotBuilt;

/// No connection, so no requests.
struct NoCalls;

impl Calls for NoCalls {
    async fn next(&mut self) -> Option<Call> {
        None
    }
}

impl Transport for NotBuilt {
    type Calls = NoCalls;

    async fn open(&mut self) -> Result<NoCalls, Unreachable> {
        Err(Unreachable)
    }
}

fn main() -> ExitCode {
    let mut window = Window::new(io::stdin().lock(), io::stdout());
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let Ok(runtime) = tokio::runtime::Builder::new_current_thread().enable_all().build() else {
        return ExitCode::FAILURE;
    };

    match runtime.block_on(command(&mut window, &arguments)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::FAILURE,
        Err(Unsafe::Open(path)) => fail(&mut window, "unsafe_file", &path),
        Err(Unsafe::Broken(path)) => fail(&mut window, "failed", &path),
    }
}

fn fail(window: &mut Terminal, key: &str, path: &Path) -> ExitCode {
    window.say(key, &[("file", &path.display().to_string())]);

    ExitCode::FAILURE
}

async fn command(window: &mut Terminal, arguments: &[String]) -> Result<bool, Unsafe> {
    let Some(places) = places() else { return Ok(false) };
    let folder = Folder::open(Folder::place(Some(places.settings.clone()), &places.home))?;

    exclude_from_backups(&places, &folder);

    match arguments.split_first() {
        Some((word, rest)) if word == "meet" => meet(window, &places, folder, rest).await,
        Some((word, [])) if word == "run" => run(window, folder).await,
        Some((word, [])) if word == "status" => status(window, &folder).await,
        Some((word, [])) if word == "allow" => allow(window, &folder).await,
        Some((word, [])) if word == "remove" => remove(window, &places, folder).await,
        _ => {
            window.say("usage", &[]);

            Ok(false)
        }
    }
}

fn places() -> Option<Places> {
    let home = PathBuf::from(std::env::var_os("HOME")?);
    let settings = std::env::var_os("XDG_CONFIG_HOME").map(PathBuf::from).filter(|path| path.is_absolute());
    let settings = settings.unwrap_or_else(|| home.join(".config"));

    Some(Places { home, settings, is_mac: cfg!(target_os = "macos") })
}

/// Leaves the folder out of the backups of a Mac; Linux has no such mark.
fn exclude_from_backups(places: &Places, folder: &Folder) {
    if places.is_mac
        && let Some(path) = folder.path().to_str()
    {
        Programs.run("tmutil", &["addexclusion", path]);
    }
}

async fn meet(window: &mut Terminal, places: &Places, folder: Folder, arguments: &[String]) -> Result<bool, Unsafe> {
    let Some(line) = std::env::var(CODE).ok().and_then(|code| Line::of(arguments, code)) else {
        window.say("usage", &[]);

        return Ok(false);
    };
    let Some(met) = meeting::meet(window, folder.clone(), line, &Programs, now())? else { return Ok(false) };
    let mut keeper = met.keeper;
    let words = met.words.join(" ");

    match met.docker.state().await {
        Docker::Missing => window.say("docker_missing", &[]),
        Docker::Off => window.say("docker_off", &[]),
        Docker::On => {}
    }

    let running = Running { control: None, asked: Some(met.asked), docker: met.docker, ends_once_met: true };
    let ended = meeting::run(&mut keeper, NotBuilt, running, |notice| tell(window, notice, &words)).await;

    if ended != Ended::Met {
        window.say("line_expired", &[]);

        return Ok(false);
    }

    if met.starts_at_login {
        let program = std::env::current_exe().map_err(|_| Unsafe::Broken(folder.file("program")))?;

        match start_at_login(&Programs, places, &program) {
            Ok(()) => {
                window.say("started", &[]);

                return Ok(true);
            }
            Err(NoStart::Unsupported) => window.say("no_login", &[]),
            Err(NoStart::Failed) => window.say("login_failed", &[]),
        }
    }

    window.say("connected", &[]);
    window.say("keep_open", &[]);

    run(window, folder).await
}

fn tell(window: &mut Terminal, notice: Notice, words: &str) {
    match notice {
        Notice::Asked => {
            window.say("compare", &[]);
            window.line(words);
            window.say("press", &[]);
        }
        Notice::Unreachable => window.say("unreachable", &[]),
        Notice::ClockWrong => window.say("clock_wrong", &[]),
        Notice::OtherRuns => window.say("other_runs", &[]),
    }
}

async fn run(window: &mut Terminal, folder: Folder) -> Result<bool, Unsafe> {
    let journal: Option<Journal> = folder.served().read_json(Journal::FILE)?;
    let key = MachineKey::read(&folder.served())?;
    let (Some(journal), Some(key)) = (journal.filter(|journal| journal.yes.is_some()), key) else {
        window.say("not_connected", &[]);

        return Ok(false);
    };
    let Ok(listening) = control::listen(&folder).await else { return Err(Unsafe::Broken(folder.path().to_owned())) };
    let Some(listener) = listening else {
        window.say("already_running", &[]);

        return Ok(true);
    };
    let docker = DockerAt(journal.docker.clone());
    let allowed: Allowed = folder.served().read_json(Allowed::FILE)?.unwrap_or_default();
    let mut keeper = Keeper::new(folder, journal, key, allowed, Clock::built(), now())?;
    let running = Running { control: Some(listener), asked: None, docker, ends_once_met: false };

    meeting::run(&mut keeper, NotBuilt, running, |notice| tell(window, notice, "")).await;

    Ok(true)
}

async fn status(window: &mut Terminal, folder: &Folder) -> Result<bool, Unsafe> {
    let answer = control::ask(folder, Word::Status).await;
    let running = answer.and_then(|answer| serde_json::from_str::<serde_json::Value>(&answer).ok());
    let built = wire::Release::built().map(|release| String::from(release.version)).unwrap_or_default();

    let Some(running) = running else {
        window.say("status_stopped", &[("version", &built)]);

        return Ok(true);
    };
    let version = running.get("version").and_then(serde_json::Value::as_str).unwrap_or(&built);
    let since = running.get("since").and_then(serde_json::Value::as_u64).unwrap_or_default();
    let since = age(window, now().saturating_sub(since));

    window.say("status_running", &[("version", version), ("since", &since)]);

    if running.get("is_clock_wrong").and_then(serde_json::Value::as_bool) == Some(true) {
        window.say("clock_wrong", &[]);
    }

    Ok(true)
}

/// How long ago, in the largest unit that fits.
fn age(window: &Terminal, seconds: u64) -> String {
    let (key, number) = match seconds {
        0..3_600 => ("minutes", seconds / 60),
        3_600..86_400 => ("hours", seconds / 3_600),
        _ => ("days", seconds / 86_400),
    };

    window.texts.of(key, &[("number", &number.to_string())])
}

async fn allow(window: &mut Terminal, folder: &Folder) -> Result<bool, Unsafe> {
    if folder.served().read_json::<Journal>(Journal::FILE)?.is_none() {
        window.say("not_connected", &[]);

        return Ok(false);
    }

    let before: Allowed = folder.served().read_json(Allowed::FILE)?.unwrap_or_default();
    let Some(allowed) = window.allowed(before) else { return Ok(false) };

    folder.served().write_json(Allowed::FILE, &allowed)?;
    control::ask(folder, Word::Allow).await;

    Ok(true)
}

/// Ends the program and forgets the journal, which cannot come back without a new line.
async fn remove(window: &mut Terminal, places: &Places, folder: Folder) -> Result<bool, Unsafe> {
    stop_at_login(&Programs, places);

    let has_ended = control::stop(&folder).await;

    let link = places.home.join(".local/bin/journal-machine");

    if std::fs::read_link(&link).is_ok_and(|target| target.starts_with(folder.path())) {
        std::fs::remove_file(&link).ok();
    }

    folder.remove_all()?;
    window.say(if has_ended { "removed" } else { "removed_still_runs" }, &[]);

    Ok(true)
}
