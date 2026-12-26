//! Says what the commands of a line do: read, write, run tests, reach the network and so on.

mod action;
mod assignment;
mod behind;
mod call;
mod find;
mod git;
mod learned;
mod outcome;
mod reading;
mod redirecting;
mod rule;
mod rules;
mod sed;
mod shell_call;
mod words;
mod wrapper;

pub use action::{Action, Actions};
pub use behind::Behind;
pub use learned::{LearnedShapes, shape_of};
pub use outcome::{LineClassification, ReadOnlyProof, SegmentClassification, Unresolved};
pub use rules::Rules;
pub(crate) use words::is_one_of;
