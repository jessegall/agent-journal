//! The bounded carrier and HTTP/2 data transfer shared by both ends of a machine connection.

mod carrier;
mod data;
mod frame;

pub use carrier::Carrier;
pub use data::{BodyError, read_body, send_body};
pub use frame::{read_frame, write_frame};
pub use {bytes, h2, tungstenite};

/// The largest decoded header list at either end of a connection.
pub const HEADER_BYTES: u32 = 8 * 1024;
/// The initial receive window of one stream.
pub const STREAM_BYTES: u32 = 64 * 1024;
/// The initial receive window shared by all streams.
pub const CONNECTION_BYTES: u32 = 2 * 1024 * 1024;
/// The most requests open on one connection.
pub const STREAMS: u32 = 32;
/// The most stream resets retained at the same time.
pub const RESETS: usize = 32;
