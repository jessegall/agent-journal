//! The one machine as the journal may ask it: what is answered, and what is refused. The program takes no order
//! without the yes of its owner.

use std::path::PathBuf;

use serde_json::json;
use tokio::sync::{oneshot, watch};
use wire::{Docker, Enroll, Event, Hello, OrderKey, Release, Request, Timestamp, Yes};

use crate::key::FILE as KEY_FILE;
use crate::{
    Against, Allowed, Answer, Call, Clock, Folder, Highest, Journal, Ledger, MachineKey, Offer, Prepared, Refused,
    SocketTransport, Texts, Trial, Unsafe, Update, system_built_for,
};

/// What an unknown machine says of itself, held only until the yes.
pub struct Enrolling {
    /// The code at the end of the line, which is kept nowhere.
    pub code: String,
    /// The name its owner gave the machine.
    pub name: String,
    /// Takes word that the journal asked, so the words can be shown.
    pub asked: Option<oneshot::Sender<()>>,
}

/// What the program holds while it runs.
pub struct Keeper {
    folder: Folder,
    journal: Journal,
    key: MachineKey,
    order_key: OrderKey,
    enrolling: Option<Enrolling>,
    allowed: Allowed,
    clock: Clock,
    highest: Highest,
    ledger: Ledger,
    update: Update,
    release: Release,
    docker: Docker,
    started: Timestamp,
    events: watch::Sender<Vec<u8>>,
}

impl Keeper {
    /// The keeper of this journal with this key. Refused when the order key cannot be read, or when what stands in
    /// the folder cannot be.
    pub fn new(
        folder: Folder,
        journal: Journal,
        key: MachineKey,
        allowed: Allowed,
        clock: Clock,
        started: Timestamp,
    ) -> Result<Self, Unsafe> {
        let served = folder.served();
        let broken = || Unsafe::Broken(served.file(Journal::FILE));
        let order_key = OrderKey::from_base64(&journal.order_key).map_err(|_| broken())?;
        let is_kept = journal.yes.is_some();
        let highest = if is_kept { served.read_json(Highest::FILE)?.unwrap_or_default() } else { Highest::default() };
        let ledger = if is_kept { served.read_json(Ledger::FILE)?.unwrap_or_default() } else { Ledger::default() };

        let update = if is_kept { served.read_json(Update::FILE)?.unwrap_or_default() } else { Update::default() };
        let release = Release::built().map_err(|_| broken())?;

        // A kept yes has to be the one of this key, or the journal would not know this machine.
        if let Some(yes) = journal.yes.as_deref() {
            order_key.open_yes(yes.as_bytes(), &journal.meeting, &key.digest(), None).map_err(|_| broken())?;
        }
        let events = watch::Sender::new(Vec::new());

        Ok(Self {
            folder,
            journal,
            key,
            order_key,
            enrolling: None,
            allowed,
            clock,
            highest,
            ledger,
            update,
            release,
            docker: Docker::Missing,
            started,
            events,
        })
    }

    /// Takes this for the program that runs, in place of what was built into it.
    pub fn runs_as(&mut self, release: Release) {
        self.release = release;
    }

    /// The program that runs.
    pub fn release(&self) -> Release {
        self.release
    }

    /// Lets the journal ask who this is, until its yes.
    pub fn enroll_with(&mut self, enrolling: Enrolling) {
        self.enrolling = Some(enrolling);
    }

    /// Whether the yes of the owner is here.
    pub fn has_yes(&self) -> bool {
        self.journal.yes.is_some()
    }

    /// Prepares a connection using the journal and key of this keeper.
    pub fn transport(&self) -> SocketTransport {
        SocketTransport::new(&self.journal, self.key.clone())
    }

    /// Whether the clock keeps the machine from taking orders.
    pub fn is_clock_wrong(&self, now: Timestamp) -> bool {
        self.clock.is_wrong(now, self.highest.signed_at)
    }

    /// Takes what the owner allows now, and says so where the events are read.
    pub fn allow(&mut self, allowed: Allowed, now: Timestamp) {
        self.allowed = allowed;
        self.tell_room(0, now);
    }

    /// Reads what the owner allows from the folder, as a command of theirs changed it.
    pub fn reread_allowed(&mut self, now: Timestamp) {
        if let Ok(Some(allowed)) = self.folder.served().read_json(Allowed::FILE) {
            self.allow(allowed, now);
        }
    }

    /// Takes how Docker is now, and says so when that changed.
    pub fn see_docker(&mut self, docker: Docker, now: Timestamp) {
        if self.docker != docker {
            self.docker = docker;
            self.tell_room(0, now);
        }
    }

    /// Answers one request.
    pub fn take(&mut self, call: Call, now: Timestamp) {
        let answer = self.answer(&call.method, &call.target, &call.body, now);

        call.reply.send(answer).ok();
    }

    /// The answer to a request. Whatever is refused gets a status alone.
    pub fn answer(&mut self, method: &str, target: &str, body: &[u8], now: Timestamp) -> Answer {
        let Ok(request) = Request::of(method, target) else { return Answer::empty(404) };

        if body.len() > request.most_body_bytes() {
            return Answer::empty(413);
        }

        match request {
            Request::Enroll => self.tell_enroll(),
            Request::Yes => self.take_yes(body, now),
            Request::Hello { .. } => self.tell_hello(now),
            Request::Events { from } => self.open_events(from, now),
            // Checking a program takes its time, so whoever runs the program takes this one itself.
            Request::Program => Answer::empty(404),
        }
    }

    fn tell_enroll(&mut self) -> Answer {
        let limits = self.allowed.limits();
        let release = self.release;
        let Some(enrolling) = self.enrolling.as_mut() else { return Answer::empty(404) };
        let enroll = Enroll {
            protocol: release.protocol,
            code: enrolling.code.clone(),
            name: enrolling.name.clone(),
            places: limits.places,
            memory_bytes: limits.memory_bytes,
            disk_bytes: limits.disk_bytes,
        };

        if let Some(asked) = enrolling.asked.take() {
            asked.send(()).ok();
        }

        said(&enroll)
    }

    /// Whether this request is a yes this machine would keep, which it does not have yet.
    pub fn would_keep(&self, method: &str, target: &str, body: &[u8], now: Timestamp) -> bool {
        matches!(Request::of(method, target), Ok(Request::Yes)) && !self.has_yes() && self.read_yes(body, now).is_ok()
    }

    /// Keeps the first yes that holds. A later one is taken and writes nothing, as the answer to the first may have
    /// been lost.
    fn take_yes(&mut self, body: &[u8], now: Timestamp) -> Answer {
        let yes = match self.read_yes(body, now) {
            Ok(yes) => yes,
            Err(status) => return Answer::empty(status),
        };

        if self.has_yes() {
            return Answer::empty(204);
        }

        let Ok(text) = String::from_utf8(body.to_vec()) else { return Answer::empty(403) };

        match self.keep_yes(text, yes.signed_at) {
            Ok(()) => Answer::empty(204),
            Err(_) => Answer::empty(500),
        }
    }

    /// The yes this body holds, or the status it is refused with.
    fn read_yes(&self, body: &[u8], now: Timestamp) -> Result<Yes, u16> {
        let known = self.journal.yes.as_deref().and_then(|yes| self.open_yes(yes.as_bytes(), None).ok());
        let machine = known.as_ref().map(|yes| &yes.machine);
        let yes = self.open_yes(body, machine).map_err(|_| 403_u16)?;

        // A signed time ahead of the clock says that the clock is behind.
        if self.is_clock_wrong(now) || self.clock.is_wrong(now, yes.signed_at) {
            return Err(409);
        }

        Ok(yes)
    }

    fn open_yes(&self, body: &[u8], machine: Option<&wire::MachineId>) -> Result<Yes, wire::Refusal> {
        self.order_key.open_yes(body, &self.journal.meeting, &self.key.digest(), machine)
    }

    /// The offer of a newer program whose signature, machine, meeting, clock and version hold; else the answer to give.
    pub fn offer_program(&mut self, body: &[u8], now: Timestamp) -> Result<Offer, Answer> {
        if !self.has_yes() {
            return Err(Answer::empty(404));
        }

        match self.read_offer(body, now) {
            Ok(offer) => Ok(offer),
            Err(refused) => Err(self.refuse(refused)),
        }
    }

    fn read_offer(&self, body: &[u8], now: Timestamp) -> Result<Offer, Refused> {
        let yes = self.journal.yes.as_deref().and_then(|yes| self.open_yes(yes.as_bytes(), None).ok());
        let machine = yes.ok_or(Refused::NotSigned)?.machine;
        let opened = self.order_key.open_program(body, &machine, &self.journal.meeting);
        let (choice, carried) = opened.map_err(|_| Refused::NotSigned)?;
        let ran = self.highest.program.map_or(self.release.version, |ran| ran.max(self.release.version));
        let lowest = self.highest.lowest.map_or(self.release.lowest, |lowest| lowest.max(self.release.lowest));

        if self.is_clock_wrong(now) || self.clock.is_wrong(now, choice.signed_at) {
            Err(Refused::Clock)
        } else if choice.version <= ran {
            Err(Refused::NotNewer)
        } else if choice.version < lowest {
            Err(Refused::BelowLowest)
        } else {
            Ok(Offer { carried: carried.to_vec(), choice })
        }
    }

    /// What the offer is checked with beside itself; none on a system the program is not made for.
    pub fn against(&self, now: Timestamp) -> Option<Against> {
        system_built_for().map(|system| Against { system, now, keys: self.highest.keys })
    }

    /// Keeps why a newer program was not taken, and gives the answer that says so.
    pub fn refuse(&mut self, refused: Refused) -> Answer {
        self.update = Update { refused: Some(refused) };
        self.folder.served().write_json(Update::FILE, &self.update).ok();

        Answer::Whole { status: 422, body: Texts::default().of(refused.text(), &[]).into_bytes() }
    }

    /// Writes down what a checked program raises, and from which program it is tried, before anything is started.
    pub fn accept(&mut self, prepared: &Prepared, from: PathBuf) -> Result<(), Refused> {
        let trial = Trial::of(prepared.version, self.release.version, from).ok_or(Refused::Disk)?;
        let highest = Highest {
            signed_at: self.highest.signed_at.max(prepared.signed_at),
            keys: prepared.keys,
            lowest: self.highest.lowest.map_or(Some(prepared.lowest), |lowest| Some(lowest.max(prepared.lowest))),
            ..self.highest
        };

        self.folder.served().write_json(Highest::FILE, &highest).map_err(|_| Refused::Disk)?;
        self.highest = highest;
        self.folder.write_json(Trial::FILE, &trial).map_err(|_| Refused::Disk)?;
        self.update = Update::default();
        self.folder.served().write_json(Update::FILE, &self.update).map_err(|_| Refused::Disk)
    }

    /// Notes that this program runs, from which time on no lower version is taken.
    pub fn has_started(&mut self) -> Result<(), Unsafe> {
        let version = self.release.version;
        let program = self.highest.program.map_or(version, |ran| ran.max(version));

        if self.highest.program != Some(program) {
            let highest = Highest { program: Some(program), ..self.highest };

            self.folder.served().write_json(Highest::FILE, &highest)?;
            self.highest = highest;
        }

        Ok(())
    }

    /// The lowest version that may still be started.
    pub fn lowest_allowed(&self) -> wire::Version {
        self.highest.lowest.map_or(self.release.lowest, |lowest| lowest.max(self.release.lowest))
    }

    /// Writes all that makes this journal the one served, in one step: the files of the journal before stay until all
    /// of the new ones are written.
    fn keep_yes(&mut self, yes: String, signed_at: Timestamp) -> Result<(), Unsafe> {
        let highest = Highest { signed_at: self.highest.signed_at.max(signed_at), ..self.highest };
        let journal = Journal { yes: Some(yes), ..self.journal.clone() };
        let files = [
            (KEY_FILE, self.key.secret()),
            (Allowed::FILE, self.written(Allowed::FILE, &self.allowed)?),
            (Ledger::FILE, self.written(Ledger::FILE, &self.ledger)?),
            (Highest::FILE, self.written(Highest::FILE, &highest)?),
            (Journal::FILE, self.written(Journal::FILE, &journal)?),
        ];

        self.folder.serve(&files)?;

        self.highest = highest;
        self.journal = journal;
        self.enrolling = None;

        Ok(())
    }

    fn written<T: serde::Serialize>(&self, name: &str, value: &T) -> Result<Vec<u8>, Unsafe> {
        serde_json::to_vec(value).map_err(|_| Unsafe::Broken(self.folder.served().file(name)))
    }

    /// The folder the program keeps all in.
    pub fn folder(&self) -> &Folder {
        &self.folder
    }

    fn tell_hello(&self, now: Timestamp) -> Answer {
        let release = self.release;
        let Some(system) = system_built_for() else { return Answer::empty(500) };
        let limits = self.allowed.limits();

        said(&Hello {
            protocol: release.protocol,
            version: release.version,
            running_since: self.started,
            system,
            docker: self.docker,
            clock: now,
            highest_order: 0,
            meeting: self.has_yes().then(|| self.journal.meeting.clone()),
            places: limits.places,
            memory_bytes: limits.memory_bytes,
            disk_bytes: limits.disk_bytes,
            update_refused: self.update.refused.map(|refused| Texts::default().of(refused.text(), &[])),
            first: None,
        })
    }

    /// The events from this number on, only after the yes. Only the newest room says anything, so one is made with the
    /// next number that is at least the one asked, which is at most one above the last.
    fn open_events(&mut self, from: u64, now: Timestamp) -> Answer {
        if !self.has_yes() {
            return Answer::empty(404);
        }

        if from > self.ledger.events.saturating_add(1) {
            return Answer::empty(400);
        }

        if self.tell_room(from, now) { Answer::Lines(self.events.subscribe()) } else { Answer::empty(500) }
    }

    /// Makes the event of the room there is now. Its number is written before anybody reads it.
    fn tell_room(&mut self, from: u64, now: Timestamp) -> bool {
        let ledger = Ledger { events: self.ledger.events.saturating_add(1).max(from) };

        // Before the yes the numbers are only held: nothing of this journal is on the disk yet.
        if self.has_yes() && self.folder.served().write_json(Ledger::FILE, &ledger).is_err() {
            return false;
        }

        self.ledger = ledger;

        let room = Event::Room {
            number: ledger.events,
            at: now,
            places: self.allowed.places,
            free_memory_bytes: self.allowed.all_memory_bytes(),
            free_disk_bytes: self.allowed.disk_bytes,
            docker: self.docker,
        };
        let Ok(line) = serde_json::to_vec(&room) else { return false };

        self.events.send_replace(line);

        true
    }

    /// What `journal-machine status` is told.
    pub fn status(&self, now: Timestamp) -> serde_json::Value {
        json!({
            "version": String::from(self.release.version),
            "since": self.started,
            "refused": self.update.refused.map(Refused::text),
            "is_clock_wrong": self.is_clock_wrong(now),
        })
    }
}

fn said<T: serde::Serialize>(value: &T) -> Answer {
    match serde_json::to_vec(value) {
        Ok(body) => Answer::Whole { status: 200, body },
        Err(_) => Answer::empty(500),
    }
}
