//! The first meeting as the person at the machine sees it, and the running of the program after it.

use std::future::Future;
use std::io::{self, BufRead, Write};
use std::path::PathBuf;
use std::pin::Pin;
use std::time::Duration;

use tokio::io::AsyncWriteExt;
use tokio::net::{UnixListener, UnixStream};
use tokio::sync::{mpsc, oneshot, watch};
use wire::{Digest, MeetingId, Request, four_words};

use crate::allowed::shown_amount;
use crate::answers::Answers;
use crate::control::{self, Word};
use crate::serving::{serve_until, watch_world};
use crate::{
    Allowed, Answer, Call, Clock, DockerAt, Enrolling, Folder, Journal, Keeper, MachineKey, Offer, Owner, Prepared,
    Refused, Seals, Sigstore, System, Texts, Transport, Unsafe, amount_of, now, prepare, watch_docker,
};

/// How long a line is good for.
pub const LINE_LASTS: Duration = Duration::from_secs(300);

/// The most characters the name of a machine has.
pub(crate) const MOST_NAME_CHARACTERS: usize = 60;

/// What the script of a line hands to the program.
pub struct Line {
    /// Where the machine connects to.
    pub address: String,
    /// The pin of the port on the own network; none at an https address.
    pub pin: Option<String>,
    /// The digest of the journal's key.
    pub journal_key: Digest,
    /// The public half of the order key, in base64.
    pub order_key: String,
    /// The number of the line.
    pub meeting: MeetingId,
    /// The code at its end.
    pub code: String,
    /// The user whose line it is; none from a journal that does not name them.
    pub owner: Option<Owner>,
}

impl Line {
    /// The line of the arguments `--address`, `--journal-key`, `--order-key`, `--meeting` and `--pin`, with the code,
    /// which is never an argument. None when one is missing, unknown or cannot be.
    pub fn of(arguments: &[String], code: String) -> Option<Self> {
        let (mut address, mut pin, mut journal_key, mut order_key, mut meeting) = (None, None, None, None, None);
        let (pairs, rest) = arguments.as_chunks::<2>();

        for [name, value] in pairs {
            let slot = match name.as_str() {
                "--address" => &mut address,
                "--pin" => &mut pin,
                "--journal-key" => &mut journal_key,
                "--order-key" => &mut order_key,
                "--meeting" => &mut meeting,
                _ => return None,
            };

            *slot = Some(value.clone());
        }

        if !rest.is_empty() || code.is_empty() {
            return None;
        }

        Some(Self {
            address: address?,
            pin,
            journal_key: Digest::try_from(journal_key?).ok()?,
            order_key: order_key?,
            meeting: MeetingId::try_from(meeting?).ok()?,
            code,
            owner: None,
        })
    }
}

/// The window the person at the machine reads and types in.
pub struct Window<R, W> {
    input: R,
    output: W,
    /// What was answered before the program started; none asks the person.
    answers: Option<Answers>,
    /// What the program says.
    pub texts: Texts,
}

impl<R: BufRead, W: Write> Window<R, W> {
    /// The window of this input and output.
    pub fn new(input: R, output: W) -> Self {
        Self { input, output, answers: None, texts: Texts::default() }
    }

    /// Takes these answers in place of asking the person.
    pub fn answer_with(&mut self, answers: Answers) {
        self.answers = Some(answers);
    }

    /// What was written to the window so far.
    pub fn output(&self) -> &W {
        &self.output
    }

    /// Writes a text on a line of its own.
    pub fn say(&mut self, key: &str, values: &[(&str, &str)]) {
        let text = self.texts.of(key, values);

        self.line(&text);
    }

    /// Writes what is no text of the program, such as the four words.
    pub fn line(&mut self, text: &str) {
        writeln!(self.output, "{text}").ok();
    }

    /// Reads one line without what stands around it. None once the input ended. The window holds the input of the
    /// program, so whoever reads it another way waits for the window for ever.
    pub fn read_line(&mut self) -> Option<String> {
        let mut line = String::new();

        if self.input.read_line(&mut line).ok()? == 0 {
            return None;
        }

        Some(line.trim().to_owned())
    }

    /// Asks and reads one line; the given one when nothing was typed. None once nobody can answer. With answers from
    /// before the start nothing is asked or read.
    fn ask(&mut self, key: &str, question: &str, given: Option<&str>) -> Option<String> {
        if let Some(answers) = &self.answers {
            return answers.typed(key);
        }

        match given {
            Some(given) => write!(self.output, "{question} [{given}]: ").ok()?,
            None => write!(self.output, "{question}: ").ok()?,
        }

        self.output.flush().ok()?;

        let answer = self.read_line()?;

        Some(if answer.is_empty() { given.unwrap_or_default().to_owned() } else { answer })
    }

    /// Asks until the answer says something.
    fn ask_for<T>(&mut self, key: &str, given: Option<&str>, read: impl Fn(&str) -> Option<T>) -> Option<T> {
        let question = self.texts.of(key, &[]);

        loop {
            let answer = self.ask(key, &question, given)?;

            match read(&answer) {
                Some(value) => return Some(value),
                None => self.say("invalid", &[]),
            }
        }
    }

    /// Asks a yes or a no; nothing typed is a no.
    fn ask_yes(&mut self, key: &str, values: &[(&str, &str)]) -> bool {
        let question = format!("{} ({})", self.texts.of(key, values), self.texts.of("yes_or_no", &[]));

        self.ask(key, &question, None).is_some_and(|answer| answer.eq_ignore_ascii_case("y"))
    }

    /// Asks a yes or a no where nothing typed is a yes; a window nobody can answer counts as yes too.
    fn ask_unless_no(&mut self, key: &str) -> bool {
        let question = format!("{} ({})", self.texts.of(key, &[]), self.texts.of("yes_or_no", &[]));

        !self.ask(key, &question, None).is_some_and(|answer| answer.eq_ignore_ascii_case("n"))
    }

    fn name(&mut self) -> Option<String> {
        self.ask_for("ask_name", None, |name| {
            let fits = !name.is_empty() && name.chars().count() <= MOST_NAME_CHARACTERS;

            (fits && !name.chars().any(char::is_control)).then(|| name.to_owned())
        })
    }

    /// Asks the three things that are allowed, and says them.
    pub fn allowed(&mut self, before: Allowed) -> Option<Allowed> {
        let places = before.places.to_string();
        let memory = shown_amount(before.memory_bytes);
        let disk = shown_amount(before.disk_bytes);
        let allowed = loop {
            let allowed = Allowed {
                places: self.ask_for("ask_places", Some(&places), |text| text.parse().ok())?,
                memory_bytes: self.ask_for("ask_memory", Some(&memory), amount_of)?,
                disk_bytes: self.ask_for("ask_disk", Some(&disk), amount_of)?,
                attended: before.attended,
                by_itself: before.by_itself,
            };

            if allowed.is_possible() {
                break allowed;
            }

            self.say("invalid", &[]);

            // Answers from before the start stay as they are, so asking again would never end.
            if self.answers.is_some() {
                return None;
            }
        };
        let places = allowed.places.to_string();
        let memory = shown_amount(allowed.memory_bytes);
        let disk = shown_amount(allowed.disk_bytes);

        self.say("allowed", &[("places", &places), ("memory", &memory), ("disk", &disk)]);

        let attended = self.ask_unless_no("ask_attended");
        let by_itself = self.ask_yes("ask_by_itself", &[]);

        Some(Allowed { attended, by_itself, ..allowed })
    }
}

/// A meeting that was agreed to at the machine and not yet in the journal.
pub struct Meeting {
    /// What answers the journal.
    pub keeper: Keeper,
    /// The four words to compare.
    pub words: [&'static str; 4],
    /// Comes once the journal asked who this is.
    pub asked: oneshot::Receiver<()>,
    /// Whether the program is to start at login.
    pub starts_at_login: bool,
    /// Where Docker listens.
    pub docker: DockerAt,
}

/// Asks all there is to ask and makes the key. Nothing is written: what the machine had stays until a yes is here.
/// None when the person does not go on.
pub fn meet<R: BufRead, W: Write>(
    window: &mut Window<R, W>,
    folder: Folder,
    line: Line,
    system: &impl System,
    started: wire::Timestamp,
) -> Result<Option<Meeting>, Unsafe> {
    let served: Option<Journal> = folder.served().read_json(Journal::FILE)?;

    if let Some(other) = served.filter(|journal| journal.journal_key != line.journal_key)
        && !window.ask_yes("other_journal", &[("host", other.host())])
    {
        return Ok(None);
    }

    let before = folder.served().read_json(Allowed::FILE)?.unwrap_or_default();
    let Some(name) = window.name() else { return Ok(None) };
    let Some(allowed) = window.allowed(before) else { return Ok(None) };
    let starts_at_login = window.ask_yes("ask_login", &[]);
    let Some(key) = MachineKey::make() else { return Err(Unsafe::Broken(folder.file("key"))) };
    let words = four_words(&line.journal_key, &key.digest(), &line.meeting);
    let journal = Journal {
        address: line.address,
        pin: line.pin,
        journal_key: line.journal_key,
        order_key: line.order_key,
        meeting: line.meeting,
        yes: None,
        docker: docker_of(system),
    };
    let docker = DockerAt(journal.docker.clone());
    let (tell, asked) = oneshot::channel();
    let mut keeper = Keeper::new(folder, journal, key, allowed, Clock::built(), started)?;

    keeper.expect_owner(line.owner);
    keeper.enroll_with(Enrolling { code: line.code, name, asked: Some(tell) });

    Ok(Some(Meeting { keeper, words, asked, starts_at_login, docker }))
}

/// The socket Docker listens on; none when there is no Docker.
fn docker_of(system: &impl System) -> Option<PathBuf> {
    let host = system.run("docker", &["context", "inspect", "--format", "{{.Endpoints.docker.Host}}"])?;

    host.strip_prefix("unix://").map(PathBuf::from)
}

/// What the running program has to say.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Notice {
    /// The journal asked who this is.
    Asked,
    /// A try did not reach the journal.
    Unreachable,
    /// The clock keeps it from taking orders.
    ClockWrong,
    /// The program that ran before does not end, so the yes is not kept.
    OtherRuns,
}

/// Why the program stopped running.
#[derive(Clone, Debug, Eq, PartialEq)]
pub enum Ended {
    /// A command asked it to.
    Stopped,
    /// No yes came while the line was good.
    Expired,
    /// The yes is kept, and the program was to end there.
    Met,
    /// A newer program is checked and written down, and takes the place of this one.
    Replaced(PathBuf),
}

/// What a running program is given beside its keeper.
pub struct Running<S = Sigstore> {
    /// The socket for the commands of the user; none until the yes of a first meeting.
    pub control: Option<UnixListener>,
    /// Comes once the journal asked who this is.
    pub asked: Option<oneshot::Receiver<()>>,
    /// Where Docker listens.
    pub docker: DockerAt,
    /// Whether it ends once the yes is kept.
    pub ends_once_met: bool,
    /// What checks the seal of a newer program.
    pub seals: S,
    /// Where the program that runs lies, to go back to.
    pub program: PathBuf,
}

/// Connects, answers the journal and the commands of the user, until it is stopped or the line ran out.
pub async fn run<T: Transport, S: Seals>(
    keeper: &mut Keeper,
    transport: T,
    running: Running<S>,
    mut say: impl FnMut(Notice),
) -> Ended {
    let (requests, mut calls) = mpsc::channel(8);
    let (docker_told, mut dockers) = mpsc::channel(2);
    let (world_told, woken) = watch::channel(0_u64);
    let (unreachable_told, mut unreachable) = mpsc::channel(1);
    let (stop, stopping) = oneshot::channel();
    let unreachable_notice = move || {
        unreachable_told.try_send(()).ok();
    };
    let closing = async {
        stopping.await.ok();
    };
    let serving = serve_until(transport, requests, woken, unreachable_notice, closing);
    let line_ends = tokio::time::sleep(LINE_LASTS);
    let Running { control, mut asked, docker, ends_once_met, seals, program } = running;
    let folder = keeper.folder().clone();
    let mut checking: Option<Checking<'_>> = None;
    let mut had_yes = keeper.has_yes();
    let mut was_wrong = false;
    let mut was_away = false;

    // Each of these ends only when there is nobody left to tell, so their end is not waited for.
    let watching = async {
        tokio::join!(watch_world(world_told), watch_docker(docker, docker_told));
    };

    tokio::pin!(serving, watching, line_ends);

    let mut is_watching = true;

    let ended = loop {
        let is_wrong = keeper.is_clock_wrong(now());

        if is_wrong && !was_wrong {
            say(Notice::ClockWrong);
        }

        was_wrong = is_wrong;

        tokio::select! {
            () = &mut serving => return Ended::Stopped,
            () = &mut watching, if is_watching => is_watching = false,
            () = &mut line_ends, if !had_yes => break Ended::Expired,
            Some(()) = unreachable.recv() => {
                if !was_away {
                    say(Notice::Unreachable);
                }

                was_away = true;
            }
            Some(state) = dockers.recv() => {
                keeper.look().await;
                keeper.see_docker(state, now());
            }
            () = pause_ends(keeper.paused_until()) => keeper.end_pause(now()),
            () = journal_asked(&mut asked) => say(Notice::Asked),
            (checked, reply) = checked(&mut checking) => {
                checking = None;

                let accepted = checked.and_then(|prepared| {
                    keeper.accept(&prepared, program.clone()).map(|()| prepared)
                });

                match accepted {
                    Ok(prepared) => {
                        reply.send(Answer::empty(204)).ok();
                        break Ended::Replaced(prepared.path);
                    }
                    Err(refused) => {
                        reply.send(keeper.refuse(refused)).ok();
                    }
                }
            }
            Some(call) = calls.recv() => {
                was_away = false;

                if matches!(Request::of(&call.method, &call.target), Ok(Request::Program)) {
                    let busy = checking.is_some();
                    let offered = if busy { Err(Answer::empty(409)) } else { keeper.offer_program(&call.body, now()) };
                    let Call { reply, .. } = call;

                    match offered {
                        Ok(offer) => checking = Some(check_offer(&seals, folder.clone(), keeper, offer, reply)),
                        Err(answer) => {
                            reply.send(answer).ok();
                        }
                    }

                    continue;
                }

                // The program that ran for an earlier line ends before the new journal is written, so it writes nothing
                // over it.
                if keeper.would_keep(&call.method, &call.target, &call.body, now())
                    && !control::stop(keeper.folder()).await
                {
                    say(Notice::OtherRuns);
                    call.reply.send(Answer::empty(503)).ok();

                    continue;
                }

                // What is asked of the room is measured first, off the loop.
                if matches!(
                    Request::of(&call.method, &call.target),
                    Ok(Request::Hello { .. } | Request::Events { .. })
                ) {
                    keeper.look().await;
                }

                keeper.take(call, now());

                if !had_yes && keeper.has_yes() {
                    had_yes = true;

                    if ends_once_met {
                        break Ended::Met;
                    }
                }
            }
            Ok(mut stream) = accept(control.as_ref()) => {
                if obey(keeper, &mut stream).await == Some(Word::Stop) {
                    break Ended::Stopped;
                }
            }
        }
    };

    stop.send(()).ok();
    serving.await;

    ended
}

/// Waits until the pause ends; for ever while there is none.
async fn pause_ends(until: Option<wire::Timestamp>) {
    match until {
        Some(until) => tokio::time::sleep(Duration::from_secs(until.saturating_sub(now()))).await,
        None => std::future::pending().await,
    }
}

/// A newer program that is being checked, with where its answer goes.
type Checking<'a> = Pin<Box<dyn Future<Output = (Result<Prepared, Refused>, oneshot::Sender<Answer>)> + 'a>>;

fn check_offer<'a, S: Seals>(
    seals: &'a S,
    folder: Folder,
    keeper: &Keeper,
    offer: Offer,
    reply: oneshot::Sender<Answer>,
) -> Checking<'a> {
    let against = keeper.against(now());

    Box::pin(async move {
        let checked = match against {
            Some(against) => prepare(seals, &folder, &offer, against).await,
            None => Err(Refused::OtherSystem),
        };

        (checked, reply)
    })
}

/// Ends once the program that is checked is; never while none is.
async fn checked(checking: &mut Option<Checking<'_>>) -> (Result<Prepared, Refused>, oneshot::Sender<Answer>) {
    match checking {
        Some(checking) => checking.await,
        None => std::future::pending().await,
    }
}

/// Ends once the journal asked who this is; never when there is nothing to wait for.
async fn journal_asked(asked: &mut Option<oneshot::Receiver<()>>) {
    if let Some(waiting) = asked {
        let heard = waiting.await.is_ok();

        *asked = None;

        if heard {
            return;
        }
    }

    std::future::pending().await
}

async fn accept(control: Option<&UnixListener>) -> io::Result<UnixStream> {
    match control {
        Some(listener) => listener.accept().await.map(|(stream, _)| stream),
        None => std::future::pending().await,
    }
}

/// Answers one command of the user.
async fn obey(keeper: &mut Keeper, stream: &mut UnixStream) -> Option<Word> {
    let word = control::word_of(stream).await?;

    if word == Word::Allow {
        keeper.reread_allowed(now());
    }

    if word == Word::Pause {
        keeper.reread_pause(now());
    }

    let answer = keeper.status(now()).to_string();

    stream.write_all(answer.as_bytes()).await.ok();

    Some(word)
}
