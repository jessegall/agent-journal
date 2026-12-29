//! Whether the clock of the machine can be trusted. With a wrong one it takes no orders.

use wire::Timestamp;

/// How far the clock of the machine and that of the journal may differ.
const MOST_DIFFERENCE: u64 = 120;

/// What the clock is compared with.
#[derive(Clone, Copy, Debug)]
pub struct Clock {
    /// When the program was built.
    pub built_at: Timestamp,
}

impl Clock {
    /// The clock of this program.
    pub fn built() -> Self {
        Self { built_at: env!("JOURNAL_MACHINE_BUILT_AT").parse().unwrap_or(0) }
    }

    /// Whether the time now cannot be right: before the program was built, or before the newest signed time it saw.
    pub fn is_wrong(self, now: Timestamp, newest_signed: Timestamp) -> bool {
        now < self.built_at || now.saturating_add(MOST_DIFFERENCE) < newest_signed
    }
}
