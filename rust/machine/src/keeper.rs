//! The one machine as the journal may ask it: what is answered, and what is refused. The program takes no order
//! without the yes of its owner.

use std::path::PathBuf;
use std::sync::{Arc, Mutex, PoisonError};

use serde_json::json;
use tokio::sync::{oneshot, watch};
use wire::{Docker, Enroll, Event, Hello, OrderKey, Release, Request, Timestamp, Yes};

use crate::key::FILE as KEY_FILE;
use crate::sense::{Found, Senses};
use crate::{
    Against, Allowed, Answer, Call, Clock, Folder, Highest, Journal, Ledger, MachineKey, Offer, Owner, Prepared,
    Refused, SocketTransport, Texts, Trial, Unsafe, Update, system_built_for,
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

/// The file that keeps until when the owner paused the machine.
pub const PAUSE_FILE: &str = "pause.json";

/// What was last measured of the machine; nothing before a first look, and nothing free counts as none.
#[derive(Clone, Copy, Debug, Default)]
struct Readings {
    is_on_battery: bool,
    free_memory_bytes: u64,
    free_disk_bytes: u64,
}

/// What the program holds while it runs.
pub struct Keeper {
    folder: Folder,
    journal: Journal,
    key: MachineKey,
    order_key: OrderKey,
    /// The user of the line, whom a yes has to name.
    named: Option<Owner>,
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
    senses: Option<Arc<Mutex<Senses>>>,
    readings: Readings,
    paused_until: Timestamp,
    spoken: u32,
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
        let named = if is_kept { served.read_json(Owner::FILE)? } else { None };
        let events = watch::Sender::new(Vec::new());
        let paused_until = served.read_json(PAUSE_FILE)?.unwrap_or_default();

        Ok(Self {
            folder,
            journal,
            key,
            order_key,
            named,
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
            senses: None,
            readings: Readings::default(),
            paused_until,
            spoken: 1,
        })
    }

    /// Measures the machine with these from now on.
    pub fn sense_with(&mut self, senses: Senses) {
        self.senses = Some(Arc::new(Mutex::new(senses)));
    }

    /// Measures what is free and what it draws from, off the loop. What cannot be told counts as none free.
    pub(crate) async fn look(&mut self) {
        let Some(senses) = self.senses.clone() else { return };
        let looked = tokio::task::spawn_blocking(move || {
            let senses = senses.lock().unwrap_or_else(PoisonError::into_inner);

            Readings {
                is_on_battery: senses.power.look() != Found::Free,
                free_memory_bytes: senses.memory.free_bytes().unwrap_or_default(),
                free_disk_bytes: senses.disk.free_bytes().unwrap_or_default(),
            }
        });

        // A look that fails says nothing: the machine then counts as on battery with nothing free.
        self.readings = looked.await.unwrap_or(Readings { is_on_battery: true, ..Readings::default() });
    }

    /// Until when the owner paused the machine; none while it is not paused.
    pub(crate) fn paused_until(&self) -> Option<Timestamp> {
        (self.paused_until > 0).then_some(self.paused_until)
    }

    /// Takes the pause the owner asked for from the folder.
    pub fn reread_pause(&mut self, now: Timestamp) {
        if let Ok(Some(until)) = self.folder.served().read_json(PAUSE_FILE) {
            self.paused_until = until;
            self.tell_room(0, now);
        }
    }

    /// Ends the pause once its time has come.
    pub(crate) fn end_pause(&mut self, now: Timestamp) {
        self.paused_until = 0;
        self.tell_room(0, now);
    }

    fn places_now(&self, now: Timestamp) -> u16 {
        self.allowed.places_now(now < self.paused_until, self.readings.is_on_battery)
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

    /// What the owner allows now.
    pub fn allowed(&self) -> Allowed {
        self.allowed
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
            Request::Hello { protocol, .. } => {
                self.spoken = protocol.map_or(1, |asked| asked.min(self.release.protocol));
                self.tell_hello(now)
            }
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

    /// Takes only a yes for this user from here on, as the line at the first meeting named them; none takes any.
    pub fn expect_owner(&mut self, named: Option<Owner>) {
        self.named = named;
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

        // A yes from before its owner was named is replaced by one that names them.
        if self.has_yes() && !(yes.owner.is_some() && self.kept_owner().is_none()) {
            return Answer::empty(204);
        }

        let Ok(text) = String::from_utf8(body.to_vec()) else { return Answer::empty(403) };
        let kept =
            if self.has_yes() { self.replace_yes(text, yes.signed_at) } else { self.keep_yes(text, yes.signed_at) };

        match kept {
            Ok(()) => Answer::empty(204),
            Err(_) => Answer::empty(500),
        }
    }

    /// The user the kept yes names; none without a yes, or with one from before protocol 2.
    fn kept_owner(&self) -> Option<wire::OwnerId> {
        let yes = self.journal.yes.as_deref()?;

        self.open_yes(yes.as_bytes(), None).ok()?.owner
    }

    /// The yes this body holds, or the status it is refused with.
    fn read_yes(&self, body: &[u8], now: Timestamp) -> Result<Yes, u16> {
        let known = self.journal.yes.as_deref().and_then(|yes| self.open_yes(yes.as_bytes(), None).ok());
        let machine = known.as_ref().map(|yes| &yes.machine);
        let yes = self.open_yes(body, machine).map_err(|_| 403_u16)?;

        if let (Some(named), Some(owner)) = (&self.named, &yes.owner)
            && named.id != *owner
        {
            return Err(403);
        }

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
        let mut files = vec![
            (KEY_FILE, self.key.secret()),
            (Allowed::FILE, self.written(Allowed::FILE, &self.allowed)?),
            (Ledger::FILE, self.written(Ledger::FILE, &self.ledger)?),
            (Highest::FILE, self.written(Highest::FILE, &highest)?),
            (Journal::FILE, self.written(Journal::FILE, &journal)?),
        ];

        if let Some(named) = &self.named {
            files.push((Owner::FILE, self.written(Owner::FILE, named)?));
        }

        self.folder.serve(&files)?;

        self.highest = highest;
        self.journal = journal;
        self.enrolling = None;

        Ok(())
    }

    /// Writes a new yes of the journal that is served into its folder, where all else stays as it is.
    fn replace_yes(&mut self, yes: String, signed_at: Timestamp) -> Result<(), Unsafe> {
        let highest = Highest { signed_at: self.highest.signed_at.max(signed_at), ..self.highest };
        let journal = Journal { yes: Some(yes), ..self.journal.clone() };
        let served = self.folder.served();

        served.write_json(Highest::FILE, &highest)?;
        self.highest = highest;
        served.write_json(Journal::FILE, &journal)?;
        self.journal = journal;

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
        let is_newer = self.spoken >= 2;
        // A yes without an owner is none from protocol 2 on, so the journal signs it anew.
        let is_owned = !is_newer || self.kept_owner().is_some();

        said(&Hello {
            protocol: release.protocol,
            version: release.version,
            running_since: self.started,
            system,
            docker: self.docker,
            clock: now,
            highest_order: 0,
            meeting: (self.has_yes() && is_owned).then(|| self.journal.meeting.clone()),
            places: self.places_now(now),
            memory_bytes: limits.memory_bytes,
            disk_bytes: limits.disk_bytes,
            update_refused: self.update.refused.map(|refused| Texts::default().of(refused.text(), &[])),
            first: None,
            attended: is_newer.then_some(self.allowed.attended),
            by_itself: is_newer.then_some(self.allowed.by_itself),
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
            places: self.places_now(now),
            free_memory_bytes: self.free_of(self.readings.free_memory_bytes),
            free_disk_bytes: self.free_of(self.readings.free_disk_bytes),
            docker: self.docker,
        };
        let Ok(line) = serde_json::to_vec(&room) else { return false };

        self.events.send_replace(line);

        true
    }

    /// A measured amount, which is 0 while Docker cannot be used.
    fn free_of(&self, measured: u64) -> u64 {
        if self.docker == Docker::On { measured } else { 0 }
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
