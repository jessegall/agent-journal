//! The program a machine runs for one journal: `status`, `allow`, `remove`, `run`, and `meet` for the script of a line.

use std::io::{self, IsTerminal as _};
use std::os::unix::process::CommandExt as _;
use std::path::{Path, PathBuf};
use std::process::ExitCode;
use std::sync::Arc;

use journal_machine::control::{self, Told, Word};
use journal_machine::meeting::{self, Ended, Line, Notice, Running, Window};
use journal_machine::sense::{Bounded, Senses, Setup};
use journal_machine::{
    Allowed, Answers, Clock, DockerAt, Folder, FolderFiles, Highest, Journal, Keeper, MachineKey, NoStart, Owner,
    PAUSE_FILE, Places, Programs, QUIET, Refused, Sigstore, System, Trial, Unsafe, Update, keep_only, lead_to, now,
    start_at_login, stop_at_login, system_built_for,
};
use seal::{MANIFEST, Manifest, PROGRAMS, Program, SEAL, Trust, Versions};
use tokio::io::AsyncReadExt;
use wire::{Digest, Docker, Release, Version};

/// Where the script of a line puts the code, so no list of programs shows it.
const CODE: &str = "JOURNAL_MACHINE_CODE";

/// Where the script of a line puts the id and the name of its user. They are no arguments, so a program from before them
/// still starts.
const OWNER: &str = "JOURNAL_MACHINE_OWNER";
const OWNER_NAME: &str = "JOURNAL_MACHINE_OWNER_NAME";

/// The longest pause at the machine, a day.
const MOST_PAUSE_MINUTES: u64 = 24 * 60;

#[path = "../../sources.rs"]
mod sources;

type Terminal = Window<io::StdinLock<'static>, io::Stdout>;

fn main() -> ExitCode {
    if sources::told() {
        return ExitCode::SUCCESS;
    }

    // The file reader starts this program again to parse, which opens nothing of this machine.
    if std::env::args().nth(1).is_some_and(|first| first == files::PARSE_ARGUMENT) {
        return files::parse_names();
    }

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
    if let Some((word, rest)) = arguments.split_first()
        && word == "check"
    {
        return Ok(check(rest).await);
    }

    // It opens none of the settings of this machine, so it cannot do what a connected machine does.
    if let Some((word, rest)) = arguments.split_first()
        && word == "files"
    {
        return Ok(files(window, rest).await);
    }

    let Some(places) = places() else { return Ok(false) };
    let folder = Folder::open(Folder::place(Some(places.settings.clone()), &places.home))?;

    exclude_from_backups(&places, &folder);

    match arguments.split_first() {
        Some((word, rest)) if word == "meet" => meet(window, &places, folder, rest).await,
        Some((word, [])) if word == "run" => run(window, &places, folder).await,
        Some((word, [])) if word == "status" => status(window, &folder).await,
        Some((word, [])) if word == "allow" => allow(window, &folder).await,
        Some((word, [minutes])) if word == "pause" => pause(window, &folder, minutes).await,
        Some((word, [])) if word == "remove" => remove(window, &places, folder).await,
        _ => {
            window.say("usage", &[]);

            Ok(false)
        }
    }
}

/// Reads one folder for a journal: `files <address> <folder> [private name...]`, with the key on the first line of the
/// input, so no list of programs shows it.
async fn files(window: &mut Terminal, arguments: &[String]) -> bool {
    let [journal, folder, private_names @ ..] = arguments else { return false };
    let Some(key) = window.read_line().filter(|key| !key.is_empty()) else { return false };

    let pin = std::env::var("JOURNAL_TLS_PIN").ok().filter(|pin| !pin.is_empty());
    let served = FolderFiles {
        journal,
        folder: Path::new(folder),
        key: &key,
        pin: pin.as_deref(),
        private_names: private_names.to_vec(),
    };

    match served.serve(QUIET).await {
        Ok(()) => true,
        Err(failure) => {
            eprintln!("journal-machine files: {failure}");

            false
        }
    }
}

/// Checks this build or verifies a staged release without running it or opening machine settings.
async fn check(arguments: &[String]) -> bool {
    match arguments {
        [] => match (Release::built(), system_built_for()) {
            (Ok(release), Some(_)) => {
                println!("{}", String::from(release.version));

                true
            }
            _ => false,
        },
        [folder, version, digest] => check_release(Path::new(folder), version, digest).await.is_some(),
        _ => false,
    }
}

async fn check_release(folder: &Path, version: &str, digest: &str) -> Option<()> {
    let system = system_built_for()?;
    let (_, file) = PROGRAMS.iter().find(|(candidate, _)| *candidate == system)?;
    let version = Version::try_from(version.to_owned()).ok()?;
    let digest = Digest::try_from(digest.to_owned()).ok()?;
    let time = now();
    if Clock::built().is_wrong(time, 0) {
        return None;
    }

    let trust = Trust::read(&folder.join("tuf"), time, Versions::default()).await.ok()?;
    let bytes = read_bounded(&folder.join(MANIFEST), Manifest::MAX_BYTES).await?;
    let bundle = read_bounded(&folder.join(SEAL), Manifest::MAX_BYTES).await?;
    let bundle = std::str::from_utf8(&bundle).ok()?;
    let manifest = Manifest::open(&trust, &bytes, bundle, version, &digest).ok()?;
    let bytes = read_bounded(&folder.join(file), Program::MAX_BYTES).await?;

    manifest.file(system).check(&bytes).ok()
}

async fn read_bounded(path: &Path, limit: usize) -> Option<Vec<u8>> {
    let file = tokio::fs::File::open(path).await.ok()?;
    let mut bytes = Vec::new();
    file.take(limit as u64 + 1).read_to_end(&mut bytes).await.ok()?;

    (bytes.len() <= limit).then_some(bytes)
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

/// The line with the user its script named; none when what it named cannot be a user.
fn owned(line: Line) -> Option<Line> {
    let Ok(id) = std::env::var(OWNER) else { return Some(line) };
    let name = std::env::var(OWNER_NAME).unwrap_or_default();

    Some(Line { owner: Some(Owner::of(id, &name)?), ..line })
}

/// Who the machine belongs to, as far as its line said. What cannot be read is left for the program to say.
fn say_owner(window: &mut Terminal, folder: &Folder) {
    let served = folder.served();

    if !matches!(served.read(Journal::FILE), Ok(Some(_))) {
        return;
    }

    match served.read_json::<Owner>(Owner::FILE).ok().flatten().filter(|owner| !owner.name.is_empty()) {
        Some(owner) => window.say("status_owner", &[("name", &owner.name)]),
        None => window.say("status_owner_unknown", &[]),
    }
}

async fn meet(window: &mut Terminal, places: &Places, folder: Folder, arguments: &[String]) -> Result<bool, Unsafe> {
    let (arguments, answers) = match Answers::take(arguments) {
        Ok(taken) => taken,
        Err(bad) => {
            let (key, name) = bad.text();
            window.say(key, &[("name", name)]);

            return Ok(false);
        }
    };
    let Some(line) = std::env::var(CODE).ok().and_then(|code| Line::of(&arguments, code)).and_then(owned) else {
        window.say("usage", &[]);

        return Ok(false);
    };

    match answers {
        Some(answers) => window.answer_with(answers),
        // An older script types its answers in a row, which would land on other questions than it meant.
        None if !io::stdin().is_terminal() => {
            window.say("command_old", &[]);

            return Ok(false);
        }
        None => {}
    }

    let Some(met) = meeting::meet(window, folder.clone(), line, &Programs, now())? else { return Ok(false) };
    let mut keeper = met.keeper;
    keeper.sense_with(senses_of(&folder, &met.docker, keeper.allowed()));
    let words = met.words.join(" ");

    match met.docker.state().await {
        Docker::Missing => window.say("docker_missing", &[]),
        Docker::Off => window.say("docker_off", &[]),
        Docker::On => {}
    }

    let running = Running {
        control: None,
        asked: Some(met.asked),
        docker: met.docker,
        ends_once_met: true,
        seals: Sigstore,
        program: std::env::current_exe().map_err(|_| Unsafe::Broken(folder.path().to_owned()))?,
    };
    let transport = keeper.transport();
    let ended = meeting::run(&mut keeper, transport, running, |notice| tell(window, notice, &words)).await;

    if ended != Ended::Met {
        window.say("line_expired", &[]);

        return Ok(false);
    }

    if met.starts_at_login {
        let program = std::env::current_exe().map_err(|_| Unsafe::Broken(folder.file("program")))?;
        // Started through the link, so the start at login follows a newer program.
        let link = link_of(places);
        let is_linked = std::fs::canonicalize(&link)
            .and_then(|target| std::fs::canonicalize(&program).map(|program| target == program))
            .unwrap_or_default();
        let program = if is_linked { link } else { program };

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

    run(window, places, folder).await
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

/// Where the program of the user is found, which leads to the one that runs.
fn link_of(places: &Places) -> PathBuf {
    places.home.join(".local/bin/journal-machine")
}

/// Runs until stopped, and becomes the newer program when the journal sent one that holds. A new one that does not
/// start gives way to the one before.
async fn run(window: &mut Terminal, places: &Places, folder: Folder) -> Result<bool, Unsafe> {
    let version = Release::built().map_err(|_| Unsafe::Broken(folder.path().to_owned()))?.version;
    let trial: Option<Trial> = folder.read_json(Trial::FILE)?;
    let tried = trial.as_ref().filter(|trial| trial.to == version);

    // Started again while another was tried: that one did not come as far as running.
    if tried.is_none() && trial.is_some() {
        give_up(&folder)?;
    }

    loop {
        let next = match serve_journal(window, places, &folder, tried).await {
            Ok(Served::Ended(has_run)) => return Ok(has_run),
            Ok(Served::Replaced(next)) => next,
            Err(broken) => match tried.and_then(|trial| back_from(&folder, trial)) {
                Some(before) => {
                    give_up(&folder)?;
                    become_program(before);

                    return Err(broken);
                }
                None => return Err(broken),
            },
        };

        become_program(&next);
        // Only a program that could not be started comes back here.
        give_up(&folder)?;
    }
}

/// The program to go back to from the one that is tried.
fn back_from<'a>(folder: &Folder, trial: &'a Trial) -> Option<&'a Path> {
    let highest: Highest = folder.served().read_json(Highest::FILE).ok().flatten().unwrap_or_default();
    let built = Release::built().ok()?.lowest;

    trial.back(highest.lowest.map_or(built, |lowest| lowest.max(built)))
}

/// Keeps that the newer program did not start, and forgets the trial.
fn give_up(folder: &Folder) -> Result<(), Unsafe> {
    folder.served().write_json(Update::FILE, &Update { refused: Some(Refused::NoStart) })?;
    folder.remove(Trial::FILE)
}

/// Turns this process into the program, with the same number. It comes back only when that could not be started.
fn become_program(program: &Path) {
    let _unstarted = std::process::Command::new(program).arg("run").exec();
}

/// How serving the journal ended.
enum Served {
    Ended(bool),
    Replaced(PathBuf),
}

async fn serve_journal(
    window: &mut Terminal,
    places: &Places,
    folder: &Folder,
    tried: Option<&Trial>,
) -> Result<Served, Unsafe> {
    let folder = folder.clone();
    let journal: Option<Journal> = folder.served().read_json(Journal::FILE)?;
    let key = MachineKey::read(&folder.served())?;
    let (Some(journal), Some(key)) = (journal.filter(|journal| journal.yes.is_some()), key) else {
        window.say("not_connected", &[]);

        return Ok(Served::Ended(false));
    };
    let Ok(listening) = control::listen(&folder).await else { return Err(Unsafe::Broken(folder.path().to_owned())) };
    let Some(listener) = listening else {
        window.say("already_running", &[]);

        return Ok(Served::Ended(true));
    };
    let docker = DockerAt(journal.docker.clone());
    let allowed: Allowed = folder.served().read_json(Allowed::FILE)?.unwrap_or_default();
    let program = std::env::current_exe().map_err(|_| Unsafe::Broken(folder.path().to_owned()))?;
    let mut keeper = Keeper::new(folder.clone(), journal, key, allowed, Clock::built(), now())?;

    keeper.sense_with(senses_of(&folder, &docker, allowed));

    keeper.has_started()?;

    if let Some(trial) = tried {
        lead_to(&link_of(places), &folder, &program);
        folder.remove(Trial::FILE)?;
        keep_only(&folder, [trial.to, trial.from]);
    }

    let running =
        Running { control: Some(listener), asked: None, docker, ends_once_met: false, seals: Sigstore, program };

    let transport = keeper.transport();

    match meeting::run(&mut keeper, transport, running, |notice| tell(window, notice, "")).await {
        Ended::Replaced(next) => Ok(Served::Replaced(next)),
        _ => Ok(Served::Ended(true)),
    }
}

async fn status(window: &mut Terminal, folder: &Folder) -> Result<bool, Unsafe> {
    let answer = control::ask(folder, Word::Status).await;
    let running = answer.and_then(|answer| serde_json::from_str::<serde_json::Value>(&answer).ok());
    let built = wire::Release::built().map(|release| String::from(release.version)).unwrap_or_default();

    let Some(running) = running else {
        window.say("status_stopped", &[("version", &built)]);
        say_owner(window, folder);
        let update: Update = folder.served().read_json(Update::FILE)?.unwrap_or_default();
        say_refused(window, update.refused.map(Refused::text));

        return Ok(true);
    };
    let version = running.get("version").and_then(serde_json::Value::as_str).unwrap_or(&built);
    let since = running.get("since").and_then(serde_json::Value::as_u64).unwrap_or_default();
    let since = age(window, now().saturating_sub(since));

    window.say("status_running", &[("version", version), ("since", &since)]);
    say_owner(window, folder);
    say_refused(window, running.get("refused").and_then(serde_json::Value::as_str));

    if running.get("is_clock_wrong").and_then(serde_json::Value::as_bool) == Some(true) {
        window.say("clock_wrong", &[]);
    }

    Ok(true)
}

fn say_refused(window: &mut Terminal, key: Option<&str>) {
    if let Some(key) = key {
        let reason = window.texts.of(key, &[]);

        window.say("status_refused", &[("reason", &reason)]);
    }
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

/// The senses of this machine, which look where the folder lies for its disk.
fn senses_of(folder: &Folder, docker: &DockerAt, allowed: Allowed) -> Senses {
    let setup = Setup {
        is_mac: cfg!(target_os = "macos"),
        is_unattended: !allowed.attended,
        root: PathBuf::from("/"),
        disk_at: folder.path().to_owned(),
        docker: docker.0.clone(),
        run_memory_bytes: allowed.memory_bytes,
        run_disk_bytes: allowed.disk_bytes / u64::from(allowed.places.max(1)),
    };

    Senses::of(Arc::new(Bounded::default()), &setup)
}

/// Offers no place for that many minutes, whatever the journal says. What runs goes on.
async fn pause(window: &mut Terminal, folder: &Folder, minutes: &str) -> Result<bool, Unsafe> {
    if folder.served().read_json::<Journal>(Journal::FILE)?.is_none() {
        window.say("not_connected", &[]);

        return Ok(false);
    }

    let Some(length) = minutes.parse::<u64>().ok().filter(|length| (1..=MOST_PAUSE_MINUTES).contains(length)) else {
        window.say("usage", &[]);

        return Ok(false);
    };

    folder.served().write_json(PAUSE_FILE, &(now() + length * 60))?;

    if control::tell(folder, Word::Pause).await == Told::Unanswered {
        window.say("pause_unanswered", &[]);

        return Ok(false);
    }

    window.say("paused", &[("number", minutes)]);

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
