//! What the programs of the journal in Rust share: how Docker asks for their health, and how they reach PHP.

mod pass_on;
mod up;

pub use pass_on::{confirm_key, pass_on};
pub use up::Up;
