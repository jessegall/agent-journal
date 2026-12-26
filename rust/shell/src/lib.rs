//! Reads a shell line into the commands it runs, and says what each of them does, without running anything.

mod argument;
mod classifying;
mod grammar;
mod lexing;
mod limit;
mod line;
mod redirect;
mod refusal;
mod span;
mod wrapping;

pub use argument::{Argument, Value, ValueType};
pub use classifying::{
    Action, Actions, Behind, LearnedShapes, LineClassification, ReadOnlyProof, Rules, SegmentClassification,
    Unresolved, shape_of,
};
pub use limit::Limit;
pub use line::{Dialect, Join, Outcome, Segment, ShellLine};
pub use redirect::{HereDocument, Redirect, RedirectType};
pub use refusal::{Reason, Refusal};
pub use span::Span;
pub use wrapping::{WrappedLine, WrappedSegment, Wrapping};
