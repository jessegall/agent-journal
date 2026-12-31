//! Whole messages over a stream of bytes: the length of each in four bytes, and then the message.

use std::io;

use tokio::io::{AsyncRead, AsyncReadExt as _, AsyncWrite, AsyncWriteExt as _};

/// Reads the next message; none once the other side closed between two of them. One with more bytes is refused unread.
pub async fn read_frame<S: AsyncRead + Unpin>(stream: &mut S, most: usize) -> io::Result<Option<Vec<u8>>> {
    let length = match stream.read_u32().await {
        Ok(length) => usize::try_from(length).unwrap_or(usize::MAX),
        Err(failure) if failure.kind() == io::ErrorKind::UnexpectedEof => return Ok(None),
        Err(failure) => return Err(failure),
    };

    if length > most {
        return Err(io::ErrorKind::InvalidData.into());
    }

    let mut message = vec![0; length];

    stream.read_exact(&mut message).await?;

    Ok(Some(message))
}

/// Writes one message whole.
pub async fn write_frame<S: AsyncWrite + Unpin>(stream: &mut S, message: &[u8]) -> io::Result<()> {
    let length = u32::try_from(message.len()).map_err(|_| io::Error::from(io::ErrorKind::InvalidInput))?;

    stream.write_u32(length).await?;
    stream.write_all(message).await?;

    stream.flush().await
}
