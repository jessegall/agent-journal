//! The program `journal-machine`: what it keeps, what it answers and how it comes back.
//!
//! It opens the way to one journal, which then asks and it answers. The way itself goes through [`Transport`].

mod allowed;
mod clock;
mod docker;
mod folder;
mod keeper;
mod key;
mod proof;
mod records;
mod serving;
mod system;
mod texts;
mod transport;

pub mod control;
pub mod meeting;

use std::time::{SystemTime, UNIX_EPOCH};

pub use allowed::{Allowed, amount_of};
pub use clock::Clock;
pub use docker::{DockerAt, watch_docker};
pub use folder::{Folder, Unsafe};
pub use keeper::{Enrolling, Keeper};
pub use key::MachineKey;
pub use proof::prove;
pub use records::{Highest, Journal, Ledger};
pub use serving::{Waits, serve};
pub use system::{NoStart, Places, Programs, System, start_at_login, stop_at_login, system_built_for};
pub use texts::Texts;
pub use transport::{Answer, Call, Calls, Transport, Unreachable, most_body_bytes};

/// The time now, in seconds since 1970.
pub fn now() -> wire::Timestamp {
    SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_secs())
}
