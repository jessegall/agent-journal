//! Independent, bounded readers for driver answer streams.

use std::io;
use tokio::io::{AsyncBufRead, AsyncBufReadExt};
use tokio::sync::mpsc;

mod control;
mod disk;
mod fragments;
mod recovery;
mod segments;
mod store;
mod writer;

pub use control::{
    Request as ControlRequest, authenticate, bind as bind_control, listen as listen_control, request as control_request,
};
pub use disk::{DiskLedger, SEGMENT_BYTES, STREAM_SEGMENTS, SegmentPermit, StreamLedger, TOTAL_SEGMENTS};
pub use fragments::{BUFFER_LIMIT, BufferBudget, FRAGMENT_BYTES, Fragment, read_fragments};
pub use recovery::{RecordFile, RecoveryKey};
pub use segments::SegmentReader;

/// A driver whose events are interpreted by the reader.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Driver {
    /// Claude stream JSON.
    Claude,
    /// Codex app server JSON-RPC.
    Codex,
}

/// The role of a provider event in a turn.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Kind {
    /// A piece of text.
    Words,
    /// A tool call or result.
    Tool,
    /// The provider ended the turn.
    End,
    /// The provider reported a refusal.
    Refusal,
    /// Another event that must still be retained.
    Other,
}

/// Classifies a provider event without changing its payload.
pub fn kind(driver: Driver, event: &serde_json::Value) -> Kind {
    match driver {
        Driver::Codex => match event.get("method").and_then(serde_json::Value::as_str) {
            Some("item/agentMessage/delta" | "item/reasoning/summaryTextDelta") => Kind::Words,
            Some("turn/completed") => Kind::End,
            Some("error") if event.pointer("/params/willRetry").and_then(serde_json::Value::as_bool) == Some(true) => {
                Kind::Refusal
            }
            Some("item/started" | "item/completed") => {
                match event.pointer("/params/item/type").and_then(serde_json::Value::as_str) {
                    Some("agentMessage" | "reasoning" | "userMessage") | None => Kind::Other,
                    Some(_) => Kind::Tool,
                }
            }
            _ => Kind::Other,
        },
        Driver::Claude => match event.get("type").and_then(serde_json::Value::as_str) {
            Some("result") if event.pointer("/origin/kind").is_none() => Kind::End,
            Some("system") if event.get("subtype").and_then(serde_json::Value::as_str) == Some("api_retry") => {
                Kind::Refusal
            }
            Some("stream_event")
                if event.pointer("/event/delta/text").is_some() || event.pointer("/event/delta/thinking").is_some() =>
            {
                Kind::Words
            }
            Some("assistant" | "user")
                if event.pointer("/message/content").and_then(serde_json::Value::as_array).is_some_and(|blocks| {
                    blocks.iter().any(|block| {
                        matches!(
                            block.get("type").and_then(serde_json::Value::as_str),
                            Some("tool_use" | "tool_result")
                        )
                    })
                }) =>
            {
                Kind::Tool
            }
            _ => Kind::Other,
        },
    }
}

/// Maximum bytes in one driver frame.
pub const FRAME_LIMIT: usize = 256 * 1024;

/// A frame belongs to exactly one stream.
#[derive(Debug, PartialEq)]
pub struct Frame {
    /// The stream which supplied the frame.
    pub stream: u64,
    /// Byte position immediately after the complete source line.
    pub position: u64,
    /// The driver's JSON event.
    pub event: serde_json::Value,
}

/// Reads complete JSON lines and sends them to this stream's receiver.
pub async fn read<R: AsyncBufRead + Unpin>(stream: u64, reader: R, sender: mpsc::Sender<Frame>) -> io::Result<()> {
    read_from(stream, 0, reader, sender).await
}

/// Reads complete lines beginning at a known source position.
pub async fn read_from<R: AsyncBufRead + Unpin>(
    stream: u64,
    start: u64,
    mut reader: R,
    sender: mpsc::Sender<Frame>,
) -> io::Result<()> {
    let mut line = Vec::new();
    let mut position = start;
    loop {
        let available = reader.fill_buf().await?;
        if available.is_empty() {
            return if line.is_empty() { Ok(()) } else { Err(io::ErrorKind::UnexpectedEof.into()) };
        }
        let count = available.iter().position(|byte| *byte == b'\n').map_or(available.len(), |at| at + 1);
        if line.len().saturating_add(count) > FRAME_LIMIT {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let complete = available.get(count.saturating_sub(1)) == Some(&b'\n');
        line.extend_from_slice(available.get(..count).ok_or(io::ErrorKind::InvalidData)?);
        reader.consume(count);
        position = position.checked_add(count as u64).ok_or(io::ErrorKind::InvalidData)?;
        if complete {
            let event = serde_json::from_slice(&line).map_err(|_| io::ErrorKind::InvalidData)?;
            sender.send(Frame { stream, position, event }).await.map_err(|_| io::ErrorKind::BrokenPipe)?;
            line.clear();
        }
    }
}
