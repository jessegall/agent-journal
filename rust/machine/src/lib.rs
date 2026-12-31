//! The program `journal-machine`: what it keeps, what it answers and how it comes back.
//!
//! It opens the way to one journal, which then asks and it answers. The way itself goes through [`Transport`].

mod allowed;
mod answers;
mod clock;
mod docker;
mod files_mode;
mod folder;
mod http_calls;
mod keeper;
mod key;
mod outer_tls;
mod proof;
mod records;
mod replace;
mod serving;
mod system;
mod texts;
mod transport;

pub mod control;
pub mod meeting;
pub mod sense;

use std::time::{SystemTime, UNIX_EPOCH};

pub use allowed::{Allowed, amount_of};
pub use answers::{Answers, BadAnswer};
pub use clock::Clock;
pub use docker::{DockerAt, watch_docker};
pub use files_mode::{FolderFiles, QUIET};
pub use folder::{Folder, Unsafe};
pub use http_calls::HttpCalls;
pub use keeper::{Enrolling, Keeper, PAUSE_FILE};
pub use key::MachineKey;
pub use proof::prove;
pub use records::{Highest, Journal, Ledger, Owner, Update};
pub use replace::{
    Against, Offer, PROGRAM_FILE, Prepared, Refused, Seals, Sigstore, Trial, keep_only, lead_to, prepare,
};
pub use serving::{Waits, serve};
pub use system::{NoStart, Places, Programs, System, start_at_login, stop_at_login, system_built_for};
pub use texts::Texts;
pub use transport::{Answer, Call, Calls, SocketTransport, Transport, Unreachable, most_body_bytes};

/// The time now, in seconds since 1970.
pub fn now() -> wire::Timestamp {
    SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_secs())
}
