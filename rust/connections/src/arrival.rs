//! Where a connection comes from: the door a front door names, and the caller it saw.

use std::fmt;
use std::net::IpAddr;

use crate::State;

/// The door a machine came through, as the front door names it in `Journal-Door`.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Door {
    /// The port of the own network.
    Network,
    /// The https address of the journal.
    Front,
}

impl Door {
    /// The door these values of `Journal-Door` name, for the name the request gave. None when the header is not there
    /// once, names no door, or names one that is closed.
    pub(crate) fn open(values: &[&str], host: &str, state: &State, now: u64) -> Option<Self> {
        let door = match values {
            ["network"] => Self::Network,
            ["front"] => Self::Front,
            _ => return None,
        };
        let is_used = !state.machines.is_empty() || state.has_open_line(now);
        let is_front = |front: &str| {
            let host = host.strip_suffix(":443").unwrap_or(host);
            let front = front.strip_suffix(":443").unwrap_or(front);

            host.eq_ignore_ascii_case(front)
        };

        (is_used && door.is_on(state) && (door == Self::Network || state.doors.front.as_deref().is_some_and(is_front)))
            .then_some(door)
    }

    /// Whether the journal has this door open.
    pub(crate) fn is_on(self, state: &State) -> bool {
        match self {
            Self::Network => state.doors.network,
            Self::Front => state.doors.front.is_some(),
        }
    }

    /// The word for it.
    pub fn as_str(self) -> &'static str {
        match self {
            Self::Network => "network",
            Self::Front => "front",
        }
    }
}

/// The address of a caller, only for limits and for the list of who came.
#[derive(Clone, Copy, Debug, Eq, Hash, PartialEq)]
pub enum Caller {
    /// The address the front door saw.
    Address(IpAddr),
    /// Something stands in between, or no address was given.
    Unknown,
}

impl Caller {
    /// Reads `Journal-Caller`. A private address at the https address says only that something stands in between.
    pub(crate) fn of(door: Door, values: &[&str]) -> Self {
        let [value] = values else { return Self::Unknown };
        let Ok(address) = value.parse::<IpAddr>() else { return Self::Unknown };

        if door == Door::Front && is_private(address) { Self::Unknown } else { Self::Address(address) }
    }
}

fn is_private(address: IpAddr) -> bool {
    match address.to_canonical() {
        // 100.64.0.0/10 is shared between a provider and its customers, so no visitor has such an address of their own.
        IpAddr::V4(address) => {
            let [first, second, ..] = address.octets();

            address.is_private()
                || address.is_loopback()
                || address.is_link_local()
                || (first == 100 && (64..128).contains(&second))
        }
        IpAddr::V6(address) => address.is_loopback() || address.is_unique_local() || address.is_unicast_link_local(),
    }
}

impl fmt::Display for Caller {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Self::Address(address) => address.fmt(formatter),
            Self::Unknown => formatter.write_str("unknown"),
        }
    }
}

/// A connection a door let in, before its proof.
#[derive(Clone, Copy, Debug)]
pub struct Arrival {
    /// The door it came through.
    pub door: Door,
    /// Who the front door saw.
    pub caller: Caller,
}
