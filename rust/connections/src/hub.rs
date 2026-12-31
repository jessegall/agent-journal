//! What the service knows: the state PHP told, and the connections that are open.

use std::collections::{HashMap, HashSet};
use std::num::NonZeroU64;
use std::sync::{Arc, Mutex};

use rustls::sign::CertifiedKey;
use tokio::sync::{mpsc, oneshot, watch};
use wire::{Digest, MachineId, MeetingId, Request};

use crate::{Door, MOST_MACHINES, Reply, State, held, now, proof};

/// Something PHP wants asked of a connected machine.
pub(crate) struct Order {
    pub(crate) request: Request,
    pub(crate) body: Vec<u8>,
    pub(crate) reply: oneshot::Sender<Reply>,
}

/// A wish to know whether a connection still answers.
pub(crate) type Probe = oneshot::Sender<()>;

/// What a connection is, by the state as it is now.
#[derive(Clone, Debug, Eq, PartialEq)]
pub(crate) enum Standing {
    /// Its key is that of a machine.
    Known(MachineId),
    /// Its key is unknown and a line waits.
    Stranger,
    /// It has to end.
    Closed,
}

/// What a connection that said `/hello` is let in as.
pub(crate) enum Claim {
    /// The one connection of its machine.
    First,
    /// It only carries files for the first.
    Second,
    /// The machine has a connection, which is asked whether it still answers.
    Twice { number: u64, probe: mpsc::Sender<Probe> },
    /// It is not let in.
    Refused,
}

/// The connection as the hub holds it.
struct Entry {
    key: Digest,
    door: Door,
    role: Role,
    standing: watch::Sender<Standing>,
    orders: mpsc::Sender<Order>,
    probes: mpsc::Sender<Probe>,
}

#[derive(Clone, Copy, Eq, PartialEq)]
enum Role {
    Arriving,
    First,
    Second(u64),
}

/// What a connection listens to after it joined.
pub(crate) struct Joined {
    /// The number it has, which `/hello` tells it.
    pub(crate) number: u64,
    pub(crate) standing: watch::Receiver<Standing>,
    pub(crate) orders: mpsc::Receiver<Order>,
    pub(crate) probes: mpsc::Receiver<Probe>,
}

#[derive(Default)]
struct Inner {
    state: Option<State>,
    key: Option<Arc<CertifiedKey>>,
    connections: HashMap<u64, Entry>,
    number: u64,
    waiting: HashMap<String, Held>,
    /// The keys of the machines that are being asked who they are.
    asked: HashSet<String>,
}

/// Who waits at a line: the digest of its key, and whether another key that came after it was told of.
struct Held {
    key: Digest,
    told_of_another: bool,
}

/// What a machine that gave the code of a line finds there.
pub(crate) enum LinePlace {
    /// Nobody waited, so it does.
    Free(Waiting),
    /// Another machine waits, and this is the first other one, which PHP is told of.
    Another,
    /// Nothing for it, and nothing to tell.
    Closed,
}

/// The one connection of a key that is being asked who it is, given back when it is dropped.
pub(crate) struct Asked {
    hub: Arc<Hub>,
    key: Digest,
}

impl Drop for Asked {
    fn drop(&mut self) {
        held(&self.hub.inner).asked.remove(self.key.as_str());
    }
}

/// The one place of a line for a machine that waits for its yes, given back when it is dropped.
pub(crate) struct Waiting {
    hub: Arc<Hub>,
    meeting: MeetingId,
}

impl Drop for Waiting {
    fn drop(&mut self) {
        held(&self.hub.inner).waiting.remove(self.meeting.as_str());
    }
}

impl Inner {
    fn standing(&self, key: &Digest, door: Door) -> Standing {
        let Some(state) = self.state.as_ref().filter(|state| door.is_on(state)) else { return Standing::Closed };

        match state.machine_of(key) {
            Some(machine) => Standing::Known(machine.id.clone()),
            None if state.has_open_line(now()) => Standing::Stranger,
            None => Standing::Closed,
        }
    }

    fn first_of(&self, key: &Digest) -> Option<(&u64, &Entry)> {
        self.connections.iter().find(|(_, entry)| entry.role == Role::First && entry.key == *key)
    }
}

/// Shared by the connections and by what PHP asks.
#[derive(Default)]
pub struct Hub {
    inner: Mutex<Inner>,
}

impl Hub {
    /// Takes a state, and closes what it no longer allows. Refused when a newer one is held; the journal's key that
    /// came with it is kept all the same.
    pub fn take(&self, mut state: State) -> bool {
        let key = state.journal_key.take().as_deref().and_then(proof::journal_key);
        let mut inner = held(&self.inner);

        inner.key = key.or_else(|| inner.key.take());

        if inner.state.as_ref().is_some_and(|known| known.revision > state.revision) {
            return false;
        }

        inner.state = Some(state);

        for entry in inner.connections.values() {
            // Sent also when it is as before: a connection that waits looks at its line with each state.
            entry.standing.send_replace(inner.standing(&entry.key, entry.door));
        }

        true
    }

    /// The revision held; 0 while there is no state.
    pub fn revision(&self) -> u64 {
        held(&self.inner).state.as_ref().map_or(0, |state| state.revision)
    }

    /// Whether the state and the journal's key are here, without which every door is closed.
    pub fn is_ready(&self) -> bool {
        let inner = held(&self.inner);

        inner.state.is_some() && inner.key.is_some()
    }

    /// Reads something of the state; none while there is none.
    pub(crate) fn read<T>(&self, read: impl FnOnce(&State) -> T) -> Option<T> {
        held(&self.inner).state.as_ref().map(read)
    }

    pub(crate) fn journal_key(&self) -> Option<Arc<CertifiedKey>> {
        held(&self.inner).key.clone()
    }

    /// Whether a connection with this key may pass the proof.
    pub(crate) fn may_meet(&self, key: &Digest) -> bool {
        self.read(|state| state.machine_of(key).is_some() || state.has_open_line(now())).unwrap_or(false)
    }

    /// Adds a proven connection.
    pub(crate) fn join(&self, key: Digest, door: Door) -> Joined {
        let mut inner = held(&self.inner);
        let (standing, standing_receiver) = watch::channel(inner.standing(&key, door));
        let (orders, orders_receiver) = mpsc::channel(4);
        let (probes, probes_receiver) = mpsc::channel(4);

        inner.number += 1;

        let number = inner.number;

        inner.connections.insert(number, Entry { key, door, role: Role::Arriving, standing, orders, probes });

        Joined { number, standing: standing_receiver, orders: orders_receiver, probes: probes_receiver }
    }

    /// Lets a connection of a known machine in, by the first connection its `/hello` names.
    pub(crate) fn claim(&self, number: u64, first: Option<NonZeroU64>) -> Claim {
        let mut inner = held(&self.inner);
        let Some(key) = inner.connections.get(&number).map(|entry| entry.key.clone()) else { return Claim::Refused };
        let role = match first {
            Some(first) => {
                let named = inner.connections.get(&first.get());

                let has_second = inner.connections.values().any(|entry| entry.role == Role::Second(first.get()));

                if has_second || !named.is_some_and(|entry| entry.role == Role::First && entry.key == key) {
                    return Claim::Refused;
                }

                Role::Second(first.get())
            }
            None => {
                if let Some((number, entry)) = inner.first_of(&key) {
                    return Claim::Twice { number: *number, probe: entry.probes.clone() };
                }

                if inner.connections.values().filter(|entry| entry.role == Role::First).count() >= MOST_MACHINES {
                    return Claim::Refused;
                }

                Role::First
            }
        };

        if let Some(entry) = inner.connections.get_mut(&number) {
            entry.role = role;
        }

        if role == Role::First { Claim::First } else { Claim::Second }
    }

    /// Takes a connection away, and ends the second one of it.
    pub(crate) fn leave(&self, number: u64) {
        let mut inner = held(&self.inner);

        inner.connections.remove(&number);

        for entry in inner.connections.values().filter(|entry| entry.role == Role::Second(number)) {
            entry.standing.send_replace(Standing::Closed);
        }
    }

    /// Ends the connections of a machine PHP does not know.
    pub(crate) fn close(&self, machine: &MachineId) {
        for entry in held(&self.inner).connections.values() {
            if *entry.standing.borrow() == Standing::Known(machine.clone()) {
                entry.standing.send_replace(Standing::Closed);
            }
        }
    }

    /// Whether the machine has its connection.
    pub(crate) fn is_connected(&self, machine: &MachineId) -> bool {
        self.orders_of(machine).is_some()
    }

    /// Whether a line still waits.
    pub(crate) fn waits(&self, meeting: &MeetingId) -> bool {
        self.read(|state| state.line_at(meeting, now()).is_some()).unwrap_or(false)
    }

    /// The place of the line for the machine of this key.
    pub(crate) fn wait_at(self: &Arc<Self>, meeting: &MeetingId, key: &Digest) -> LinePlace {
        let mut inner = held(&self.inner);

        match inner.waiting.get_mut(meeting.as_str()) {
            None => {
                inner.waiting.insert(meeting.as_str().to_owned(), Held { key: key.clone(), told_of_another: false });
                drop(inner);

                LinePlace::Free(Waiting { hub: self.clone(), meeting: meeting.clone() })
            }
            Some(first) if first.key != *key && !first.told_of_another => {
                first.told_of_another = true;

                LinePlace::Another
            }
            Some(_) => LinePlace::Closed,
        }
    }

    /// Takes the one turn of this key to say who it is; none while another connection has it.
    pub(crate) fn ask_who(self: &Arc<Self>, key: &Digest) -> Option<Asked> {
        let is_free = held(&self.inner).asked.insert(key.as_str().to_owned());

        is_free.then(|| Asked { hub: self.clone(), key: key.clone() })
    }

    /// Asks a connected machine something for PHP; none when it is not connected or does not answer.
    pub(crate) async fn order(&self, machine: &MachineId, request: Request, body: Vec<u8>) -> Option<Reply> {
        let orders = self.orders_of(machine)?;
        let (reply, answered) = oneshot::channel();

        orders.send(Order { request, body, reply }).await.ok()?;
        answered.await.ok()
    }

    fn orders_of(&self, machine: &MachineId) -> Option<mpsc::Sender<Order>> {
        let inner = held(&self.inner);
        let key = inner.state.as_ref()?.machines.iter().find(|known| known.id == *machine).map(|known| &known.key)?;

        // A yes follows the state that names the machine at once, while its `/hello` may still be under way.
        let arriving = || inner.connections.values().find(|entry| entry.role == Role::Arriving && entry.key == *key);

        inner.first_of(key).map(|(_, entry)| entry).or_else(arriving).map(|entry| entry.orders.clone())
    }
}
