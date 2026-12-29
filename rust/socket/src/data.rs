use std::future::poll_fn;

use bytes::Bytes;
use h2::{RecvStream, SendStream};

/// Why an HTTP/2 body could not be collected.
#[derive(Debug)]
pub enum BodyError {
    /// The peer sent more than the request permits.
    TooLarge,
    /// The stream is no longer usable.
    Closed,
}

/// Reads at most the specified number of bytes, returning credit as bytes are consumed.
pub async fn read_body(mut stream: RecvStream, limit: usize) -> Result<Vec<u8>, BodyError> {
    let mut body = Vec::new();

    while let Some(part) = stream.data().await {
        let part = part.map_err(|_| BodyError::Closed)?;

        if part.len() > limit.saturating_sub(body.len()) {
            return Err(BodyError::TooLarge);
        }

        body.extend_from_slice(&part);
        stream.flow_control().release_capacity(part.len()).map_err(|_| BodyError::Closed)?;
    }

    Ok(body)
}

/// Sends only within the stream's available flow-control credit.
pub async fn send_body(stream: &mut SendStream<Bytes>, mut data: Bytes, end: bool) -> Option<()> {
    if data.is_empty() && end {
        return stream.send_data(data, true).ok();
    }

    while !data.is_empty() {
        stream.reserve_capacity(data.len().min(super::STREAM_BYTES as usize));
        let capacity = poll_fn(|context| stream.poll_capacity(context)).await?.ok()?;
        let take = capacity.min(data.len());
        let part = data.split_to(take);

        stream.send_data(part, end && data.is_empty()).ok()?;
    }

    Some(())
}
