//! One proven connection, in the order of its requests.
//!
//! A known machine is asked `/hello` and then its events. An unknown one is asked `/enroll` and then nothing, until a
//! state names its key.

use std::sync::Arc;
use std::time::Duration;

use tokio::sync::{mpsc, watch};
use tokio::time::Instant;
use wire::{Digest, Enroll, Event, Hello, MOST_ENROLL_BYTES, MOST_HELLO_BYTES, MachineId, Release, Request};

use crate::hub::{Claim, Joined, LinePlace, Order, Probe, Standing};
use crate::{Answered, Arrival, Connections, Events, Journal, Link, Pass, Report, now};

/// How long between two signs of life.
const PING_EVERY: Duration = Duration::from_secs(25);

/// How long without an answer before a connection is gone.
const GONE_AFTER: Duration = Duration::from_secs(60);

/// How long the first of two connections with one key has to answer.
const TWICE_PATIENCE: Duration = Duration::from_secs(5);

/// The most bytes of the answer to a signed request.
pub(crate) const MOST_ORDER_REPLY_BYTES: usize = 4096;

/// How long an unknown machine has for its one answer.
const ENROLL_PATIENCE: Duration = Duration::from_secs(5);

/// How long a known machine has to say who it is, both questions together.
const HELLO_PATIENCE: Duration = Duration::from_secs(5);

/// Serves the connection until it ends, and takes it out of what is open.
pub(crate) async fn serve<J: Journal, L: Link>(
    service: Arc<Connections<J>>,
    link: L,
    key: Digest,
    arrival: Arrival,
    pass: Pass,
    joined: Joined,
) {
    let number = joined.number;
    let mut standing = joined.standing;
    let talk = Talk { service: &service, link: &link, key, arrival, number };
    let mut orders = joined.orders;
    let mut probes = joined.probes;
    let mut first_of = None;

    tokio::select! {
        () = talk.run(standing.clone(), pass, &mut orders, &mut first_of) => {}
        () = closed(&mut standing) => {}
        () = keep_alive(&link, &mut probes) => {}
    }

    service.hub.leave(number);

    if let Some(machine) = first_of {
        service.watch_for(machine);
    }
}

/// Ends once the connection has to, or once it is no longer the machine it was.
pub(crate) async fn closed(standing: &mut watch::Receiver<Standing>) {
    let mut was = standing.borrow_and_update().clone();

    while was != Standing::Closed {
        if standing.changed().await.is_err() {
            return;
        }

        let is = standing.borrow_and_update().clone();

        if matches!(was, Standing::Known(_)) && is != was {
            return;
        }

        was = is;
    }
}

/// Pings every 25 seconds, ends after 60 without an answer, and answers who wants to know whether it lives.
async fn keep_alive<L: Link>(link: &L, probes: &mut mpsc::Receiver<Probe>) {
    let mut heard = Instant::now();
    let mut next = heard + PING_EVERY;

    loop {
        tokio::select! {
            () = tokio::time::sleep_until(heard + GONE_AFTER) => return,
            () = tokio::time::sleep_until(next) => {
                next = Instant::now() + PING_EVERY;

                match tokio::time::timeout_at(heard + GONE_AFTER, link.ping()).await {
                    Ok(Ok(())) => heard = Instant::now(),
                    _ => return,
                }
            }
            Some(probe) = probes.recv() => {
                if matches!(tokio::time::timeout(TWICE_PATIENCE, link.ping()).await, Ok(Ok(()))) {
                    heard = Instant::now();
                    probe.send(()).ok();
                }
            }
        }
    }
}

struct Talk<'a, J, L> {
    service: &'a Arc<Connections<J>>,
    link: &'a L,
    key: Digest,
    arrival: Arrival,
    number: u64,
}

impl<J: Journal, L: Link> Talk<'_, J, L> {
    /// Says who is there and serves it. Returns when nothing more is to be said; `first_of` then names the machine
    /// whose one connection this was.
    async fn run(
        &self,
        mut standing: watch::Receiver<Standing>,
        pass: Pass,
        orders: &mut mpsc::Receiver<Order>,
        first_of: &mut Option<MachineId>,
    ) {
        let found = standing.borrow_and_update().clone();
        let mut pass = Some(pass);
        let machine = match found {
            Standing::Known(machine) => machine,
            Standing::Stranger => match self.wait_for_yes(&mut standing, &mut pass).await {
                Some(machine) => machine,
                None => return,
            },
            Standing::Closed => return,
        };

        let Some(turn) = self.service.hub.ask_who(&self.key) else { return };
        let Ok(Some(hello)) = tokio::time::timeout(HELLO_PATIENCE, self.hello()).await else { return };
        let heard_at = now();
        let claim = self.claim(&machine, &hello).await;

        // Only now it no longer counts among those that have not shown who they are.
        drop(pass);
        drop(turn);

        match claim {
            Claim::First => {}
            // A second connection carries only files, which no request of this version does.
            Claim::Second => return std::future::pending().await,
            Claim::Twice { .. } | Claim::Refused => return,
        }

        *first_of = Some(machine.clone());

        // An older program is spoken to in its own protocol; a newer one is asked for no events.
        let speaks_it = Release::built().is_ok_and(|release| hello.protocol <= release.protocol);
        let has_yes = hello.meeting.is_some();

        let stored = self.service.post(Report::Connected {
            machine: machine.clone(),
            door: self.arrival.door.as_str(),
            caller: self.arrival.caller.to_string(),
            hello,
            heard_at,
        });

        if !has_yes && !self.wait_for_confirmation(orders).await {
            return;
        }

        // PHP stores what the machine said of itself before its first event, so the older of the two never comes last.
        let events = async {
            stored.await.ok();
            self.follow(&machine, speaks_it).await;
        };

        tokio::select! {
            () = events => {}
            () = self.obey(orders) => {}
        }
    }

    /// Asks an unknown machine its one thing, tells PHP when it gave the code of a line, and waits for a state that
    /// names its key, for as long as that line does.
    async fn wait_for_yes(
        &self,
        standing: &mut watch::Receiver<Standing>,
        pass: &mut Option<Pass>,
    ) -> Option<MachineId> {
        let enroll = self.enroll().await?;
        let (meeting, until) = self
            .service
            .hub
            .read(|state| state.line_of(&enroll.code, now()).map(|line| (line.meeting.clone(), line.until)))
            .flatten()?;
        // One connection waits for each line, and it is counted apart from those at the door. PHP is told of the first
        // other key that comes to a line, so that it is logged as refused.
        let place = match self.service.hub.wait_at(&meeting, &self.key) {
            LinePlace::Free(place) => Some(place),
            LinePlace::Another => None,
            LinePlace::Closed => return None,
        };

        *pass = None;

        let report = Report::Enrolled {
            meeting: meeting.clone(),
            key: self.key.clone(),
            door: self.arrival.door.as_str(),
            caller: self.arrival.caller.to_string(),
            protocol: enroll.protocol,
            name: enroll.name,
            places: enroll.places,
            memory_bytes: enroll.memory_bytes,
            disk_bytes: enroll.disk_bytes,
        };
        let ends = Instant::now() + Duration::from_secs(until.saturating_sub(now()));

        match tokio::time::timeout_at(ends, self.service.deliver(&report)).await {
            Ok(Answered::Stored { .. }) => {}
            _ => return None,
        }

        let _waiting = place?;

        loop {
            let found = standing.borrow_and_update().clone();

            match found {
                Standing::Known(machine) => return Some(machine),
                Standing::Stranger if self.service.hub.waits(&meeting) => {}
                Standing::Stranger | Standing::Closed => return None,
            }

            tokio::select! {
                () = tokio::time::sleep_until(ends) => return None,
                changed = standing.changed() => changed.ok()?,
            }
        }
    }

    async fn enroll(&self) -> Option<Enroll> {
        let asked = self.answer(Request::Enroll, MOST_ENROLL_BYTES);
        let body = tokio::time::timeout(ENROLL_PATIENCE, asked).await.ok()??;

        Enroll::read(&body).ok()
    }

    /// Who the machine is, in the higher protocol both speak: the first question is always that of protocol 1.
    async fn hello(&self) -> Option<Hello> {
        let first = self.hello_in(None).await?;
        let ours = Release::built().ok()?.protocol;
        let spoken = first.protocol.min(ours);

        if spoken < 2 { Some(first) } else { self.hello_in(Some(spoken)).await }
    }

    async fn hello_in(&self, protocol: Option<u32>) -> Option<Hello> {
        let request = Request::Hello { connection: self.number, protocol };
        let body = self.answer(request, MOST_HELLO_BYTES).await?;

        Hello::read(&body).ok()
    }

    /// The body of an answer with status 200 to a request without one.
    async fn answer(&self, request: Request, most: usize) -> Option<Vec<u8>> {
        let asked = self.link.ask(request, Vec::new(), most);
        let reply = tokio::time::timeout(GONE_AFTER, asked).await.ok()?.ok()?;

        (reply.status == 200 && reply.body.len() <= most).then_some(reply.body)
    }

    /// What the connection is let in as. When the machine has one already, that one is asked first; only when it does
    /// not answer, this one takes its place.
    async fn claim(&self, machine: &MachineId, hello: &Hello) -> Claim {
        let claim = self.service.hub.claim(self.number, hello.first);
        let Claim::Twice { number, probe } = claim else { return claim };
        let (answer, answered) = tokio::sync::oneshot::channel();

        if probe.send(answer).await.is_ok() && answered.await.is_ok() {
            self.service.post(Report::Twice {
                machine: machine.clone(),
                door: self.arrival.door.as_str(),
                caller: self.arrival.caller.to_string(),
            });

            return Claim::Refused;
        }

        self.service.hub.leave(number);
        self.service.hub.claim(self.number, hello.first)
    }

    /// Reads the events and hands each to PHP, one at a time: the next is read once PHP stored it. A machine that
    /// speaks a newer protocol is asked for none.
    async fn follow(&self, machine: &MachineId, speaks_it: bool) {
        if !speaks_it {
            return std::future::pending().await;
        }

        let from = self
            .service
            .hub
            .read(|state| state.machines.iter().find(|known| known.id == *machine).map(|known| known.events_from))
            .flatten();
        let Some(from) = from else { return };
        let Ok(mut events) = self.link.events(from).await else { return };

        while let Ok(Some(line)) = events.next().await {
            let Ok(event) = Event::read(&line) else { return };
            let Event::Room { number, .. } = event;

            if !self.service.is_new_event(machine, number, from) {
                continue;
            }

            let heard_at = now();

            self.service.wait_for_room(machine).await;
            self.service.deliver(&Report::Event { machine: machine.clone(), event, heard_at }).await;
            self.service.told_room(machine, number);
        }
    }

    /// Passes on what PHP signed, and gives back what the machine answers.
    async fn obey(&self, orders: &mut mpsc::Receiver<Order>) {
        while let Some(order) = orders.recv().await {
            if self.pass(order).await.is_none() {
                return;
            }
        }
    }

    /// Waits until a newly approved machine has stored its signed yes and can supply events.
    async fn wait_for_confirmation(&self, orders: &mut mpsc::Receiver<Order>) -> bool {
        while let Some(order) = orders.recv().await {
            let is_yes = order.request == Request::Yes;

            match self.pass(order).await {
                Some(204) if is_yes => return true,
                Some(_) => {}
                None => return false,
            }
        }

        false
    }

    /// Delivers a signed request and returns the status given by the machine.
    async fn pass(&self, order: Order) -> Option<u16> {
        let asked = self.link.ask(order.request, order.body, MOST_ORDER_REPLY_BYTES);
        let reply = tokio::time::timeout(GONE_AFTER, asked).await.ok()?.ok()?;
        let status = reply.status;

        order.reply.send(reply).ok();

        Some(status)
    }
}

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use journal_socket::h2::server;
    use tokio::net::{TcpListener, TcpStream};
    use tokio::time::{pause, timeout};

    use super::*;
    use crate::http_link::HttpLink;

    #[tokio::test]
    async fn http2_silence_ends_the_connection_after_sixty_seconds() {
        let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
        let address = listener.local_addr().unwrap();
        let peer = tokio::spawn(async move {
            let (socket, _) = listener.accept().await.unwrap();
            server::handshake(socket).await.unwrap()
        });
        let socket = TcpStream::connect(address).await.unwrap();
        let link = HttpLink::open(socket).await.unwrap();
        let _silent_peer = peer.await.unwrap();
        let (_probe, mut probes) = mpsc::channel(1);

        pause();
        let watching = keep_alive(&link, &mut probes);
        tokio::pin!(watching);

        assert!(timeout(GONE_AFTER - Duration::from_secs(1), &mut watching).await.is_err());
        assert!(timeout(Duration::from_secs(1), watching).await.is_ok());
    }
}
