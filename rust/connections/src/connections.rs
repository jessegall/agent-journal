//! The service as a whole: who is let in, and what PHP hears.

use std::collections::HashMap;
use std::future::Future;
use std::sync::{Arc, Mutex};
use std::time::Duration;

use tokio::io::{AsyncRead, AsyncWrite};
use tokio::sync::oneshot;
use tokio::task::AbortHandle;
use tokio::time::Instant;
use wire::MachineId;

use crate::{
    Answered, Arrival, Caller, Door, Gate, Hub, Journal, Link, Pass, Proven, Report, held, now, proof, session,
};

/// The longest wait between two tries to reach PHP.
const LONGEST_WAIT: Duration = Duration::from_secs(30);

/// How long a machine may be without a connection before PHP hears it is gone.
const GONE_AFTER: Duration = Duration::from_secs(60);

/// How long PHP may hear nothing before the service says that it is there.
const ALIVE_EVERY: Duration = Duration::from_secs(60);

/// The window in which the arrivals of one machine are counted.
const MINUTE: Duration = Duration::from_secs(60);

/// The most times a minute PHP hears that one machine is there, or that a second program knocks as it.
const ARRIVALS_A_MINUTE: usize = 3;

/// How long between two rooms of one machine.
const ROOM_EVERY: Duration = Duration::from_secs(5);

/// What PHP was told of one machine, which bounds what a machine makes it hear.
#[derive(Default)]
struct Heard {
    next_event: u64,
    room_due: Option<Instant>,
    arrivals: Vec<Instant>,
}

/// The reports of which only the newest of each machine is still sent.
type Waiting = HashMap<(&'static str, Option<String>), AbortHandle>;

/// The service, over the PHP it asks.
pub struct Connections<J> {
    pub(crate) hub: Arc<Hub>,
    journal: J,
    gate: Gate,
    waiting: Mutex<Waiting>,
    reported: Mutex<Instant>,
    away: Mutex<HashMap<String, AbortHandle>>,
    heard: Mutex<HashMap<String, Heard>>,
}

impl<J: Journal> Connections<J> {
    /// A service that holds nothing yet, so every door is closed.
    pub fn new(hub: Arc<Hub>, journal: J) -> Arc<Self> {
        Arc::new(Self {
            hub,
            journal,
            gate: Gate::default(),
            waiting: Mutex::default(),
            reported: Mutex::new(Instant::now()),
            away: Mutex::default(),
            heard: Mutex::default(),
        })
    }

    /// Starts a task that can ask the journal, such as the one that serves a visitor of the door.
    pub(crate) fn start(&self, task: impl Future<Output = ()> + Send + 'static) {
        self.journal.spawn(task);
    }

    /// Asks PHP for its state until it gave it with the journal's key, and from then on says now and then that the
    /// service is there. A machine that PHP holds for connected and that is not back in a minute is gone.
    pub async fn run(self: Arc<Self>) {
        let mut wait = Duration::from_secs(1);

        while !self.refresh().await || !self.hub.is_ready() {
            tokio::time::sleep(wait).await;
            wait = (wait * 2).min(LONGEST_WAIT);
        }

        let online: Option<Vec<MachineId>> = self.hub.read(|state| {
            state.machines.iter().filter(|machine| machine.is_online).map(|machine| machine.id.clone()).collect()
        });

        for machine in online.unwrap_or_default() {
            self.watch_for(machine);
        }

        self.say_alive().await;
    }

    async fn say_alive(self: &Arc<Self>) {
        loop {
            let due = *held(&self.reported) + ALIVE_EVERY;

            tokio::time::sleep_until(due).await;

            if *held(&self.reported) + ALIVE_EVERY > Instant::now() {
                continue;
            }

            *held(&self.reported) = Instant::now();

            if self.hub.read(|state| !state.machines.is_empty()).unwrap_or(false) {
                self.post(Report::Alive);
            }
        }
    }

    /// The door and the caller of a request for `/connect`, with a place among the connections without a proof. None
    /// when the door is closed, the key of the journal is not here, or too many came.
    pub fn admit(&self, doors: &[&str], host: &str, callers: &[&str]) -> Option<(Arrival, Pass)> {
        if !self.hub.is_ready() {
            return None;
        }

        let door = self.hub.read(|state| Door::open(doors, host, state, now())).flatten()?;
        let caller = Caller::of(door, callers);

        Some((Arrival { door, caller }, self.gate.enter(caller)?))
    }

    /// Takes the proof over the carrier, lets `speak` open the requests inside it, and serves the connection until it
    /// ends.
    pub async fn meet<S, L, F>(
        self: Arc<Self>,
        carrier: S,
        arrival: Arrival,
        pass: Pass,
        speak: impl FnOnce(Proven<S>) -> F,
    ) where
        S: AsyncRead + AsyncWrite + Unpin + Send,
        L: Link,
        F: Future<Output = Option<L>> + Send,
    {
        let until = Instant::now() + proof::PATIENCE;
        self.meet_before(carrier, arrival, pass, until, speak).await;
    }

    /// Completes the proof and opens the requests before the original arrival deadline.
    pub(crate) async fn meet_before<S, L, F>(
        self: Arc<Self>,
        carrier: S,
        arrival: Arrival,
        pass: Pass,
        until: Instant,
        speak: impl FnOnce(Proven<S>) -> F,
    ) where
        S: AsyncRead + AsyncWrite + Unpin + Send,
        L: Link,
        F: Future<Output = Option<L>> + Send,
    {
        let proof = proof::prove(self.hub.clone(), carrier);
        let Ok(Some(proven)) = tokio::time::timeout_at(until, proof).await else { return };
        let key = proven.key.clone();
        // It joins at once, so a new state reaches it while the requests are being opened.
        let mut joined = self.hub.join(key.clone(), arrival.door);
        let link = tokio::select! {
            link = tokio::time::timeout_at(until, speak(proven)) => link.ok().flatten(),
            () = session::closed(&mut joined.standing) => None,
        };
        let Some(link) = link else { return self.hub.leave(joined.number) };

        session::serve(self, link, key, arrival, pass, joined).await;
    }

    /// Whether this event of the machine has a number PHP has not had, from the one asked.
    pub(crate) fn is_new_event(&self, machine: &MachineId, number: u64, from: u64) -> bool {
        number >= held(&self.heard).entry(machine.as_str().to_owned()).or_default().next_event.max(from)
    }

    /// Waits until PHP may hear of the room of this machine again.
    pub(crate) async fn wait_for_room(&self, machine: &MachineId) {
        let due = held(&self.heard).get(machine.as_str()).and_then(|heard| heard.room_due);

        if let Some(due) = due {
            tokio::time::sleep_until(due).await;
        }
    }

    /// Notes that PHP had the room of this number.
    pub(crate) fn told_room(&self, machine: &MachineId, number: u64) {
        let mut heard = held(&self.heard);
        let heard = heard.entry(machine.as_str().to_owned()).or_default();

        heard.next_event = number.saturating_add(1);
        heard.room_due = Some(Instant::now() + ROOM_EVERY);
    }

    /// Waits until PHP may hear again that somebody arrived as this machine.
    async fn wait_to_arrive(&self, machine: &str) {
        loop {
            let due = {
                let mut heard = held(&self.heard);
                let arrivals = &mut heard.entry(machine.to_owned()).or_default().arrivals;
                let now = Instant::now();

                arrivals.retain(|at| now - *at < MINUTE);

                match arrivals.first() {
                    Some(oldest) if arrivals.len() >= ARRIVALS_A_MINUTE => *oldest + MINUTE,
                    _ => return arrivals.push(now),
                }
            };

            tokio::time::sleep_until(due).await;
        }
    }

    /// Reads the state of PHP and takes it.
    async fn refresh(&self) -> bool {
        match self.journal.state().await {
            Ok(state) => {
                self.hub.take(state);
                true
            }
            Err(_) => false,
        }
    }

    /// Tells PHP, and tries again after 1, 2, 4 to 30 seconds until it answers. A higher revision in the answer
    /// brings the state anew.
    pub(crate) async fn deliver(&self, report: &Report) -> Answered {
        let mut wait = Duration::from_secs(1);

        loop {
            *held(&self.reported) = Instant::now();

            if let Ok(answered) = self.journal.report(report, self.hub.revision()).await {
                self.follow(report, answered).await;

                return answered;
            }

            tokio::time::sleep(wait).await;
            wait = (wait * 2).min(LONGEST_WAIT);
        }
    }

    async fn follow(&self, report: &Report, answered: Answered) {
        match (answered, report.subject().1) {
            (Answered::Stored { revision }, _) => {
                if revision > self.hub.revision() {
                    self.refresh().await;
                }
            }
            (Answered::UnknownMachine | Answered::Refused, Some(machine)) => self.hub.close(machine),
            (Answered::UnknownMachine | Answered::LineTaken | Answered::Refused, _) => {}
        }
    }

    /// Tells PHP beside whatever else happens. A newer report of the same sort about the same machine takes the place
    /// of one that still waits. Gives what comes once PHP answered, and ends without a word when another took its place.
    pub(crate) fn post(self: &Arc<Self>, report: Report) -> oneshot::Receiver<()> {
        let (word, machine) = report.subject();
        let subject = (word, machine.map(|machine| machine.as_str().to_owned()));
        let arrives = matches!(report, Report::Connected { .. } | Report::Twice { .. });
        let arriving = subject.1.clone().filter(|_| arrives);
        let service = self.clone();
        let (answered, stored) = oneshot::channel();
        let sending = self.journal.spawn(async move {
            if let Some(machine) = arriving {
                service.wait_to_arrive(&machine).await;
            }

            service.deliver(&report).await;
            answered.send(()).ok();
        });

        if let Some(older) = held(&self.waiting).insert(subject, sending) {
            older.abort();
        }

        stored
    }

    /// Tells PHP in a minute that the machine is gone, unless it has its connection then. A machine that came back and
    /// left again has a minute from the last time.
    pub(crate) fn watch_for(self: &Arc<Self>, machine: MachineId) {
        let service = self.clone();
        let at = now();
        let name = machine.as_str().to_owned();
        let waiting = self.journal.spawn(async move {
            tokio::time::sleep(GONE_AFTER).await;

            let is_known = service.hub.read(|state| state.machines.iter().any(|known| known.id == machine));

            if is_known == Some(true) && !service.hub.is_connected(&machine) {
                service.post(Report::Gone { machine, at });
            }
        });

        if let Some(older) = held(&self.away).insert(name, waiting) {
            older.abort();
        }
    }
}
