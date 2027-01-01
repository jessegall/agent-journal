//! Fixed-size byte fragments sharing one program-wide buffer budget.

use std::io;
use std::sync::Arc;
use tokio::io::{AsyncBufRead, AsyncBufReadExt};
use tokio::sync::{OwnedSemaphorePermit, Semaphore, mpsc};

/// Maximum bytes read in one fragment.
pub const FRAGMENT_BYTES: usize = 16 * 1024;
/// Maximum charged bytes in all live fragment buffers.
pub const BUFFER_LIMIT: usize = 8 * 1024 * 1024;
// Leaves space in the same total budget for control requests when payloads are stalled.
const PAYLOAD_LIMIT: usize = 6 * 1024 * 1024;
// The part of the payload that fragments may hold while no disk takes them.
const BACKLOG_LIMIT: usize = 4 * 1024 * 1024;
// Includes the source buffer, record serialization and encrypted copy.
const CHARGE: u32 = 3 * (FRAGMENT_BYTES as u32 + 128);

/// One shared limit for the byte buffers of every stream.
#[derive(Clone)]
pub struct BufferBudget {
    total: Arc<Semaphore>,
    payload: Arc<Semaphore>,
    backlog: Arc<Semaphore>,
}

pub(crate) struct BufferReservation {
    _total: OwnedSemaphorePermit,
    _payload: OwnedSemaphorePermit,
    backlog: Option<OwnedSemaphorePermit>,
}

impl Default for BufferBudget {
    fn default() -> Self {
        Self {
            total: Arc::new(Semaphore::new(BUFFER_LIMIT)),
            payload: Arc::new(Semaphore::new(PAYLOAD_LIMIT)),
            backlog: Arc::new(Semaphore::new(BACKLOG_LIMIT)),
        }
    }
}

impl BufferBudget {
    /// Returns the bytes currently reserved by fragments.
    pub fn used(&self) -> usize {
        BUFFER_LIMIT - self.total.available_permits()
    }

    pub(crate) async fn reserve(&self) -> io::Result<BufferReservation> {
        self.reserve_payload(CHARGE).await
    }

    pub(crate) async fn reserve_control(&self) -> io::Result<OwnedSemaphorePermit> {
        self.total.clone().acquire_many_owned(2048).await.map_err(|_| io::ErrorKind::BrokenPipe.into())
    }

    /// Charges a fragment only for its bytes while it waits in memory, or refuses when that room is used up.
    pub(crate) fn keep(&self, fragment: &mut Fragment) -> bool {
        if fragment.permit.backlog.is_some() {
            return true;
        }
        let size = fragment.memory();
        let Ok(backlog) = self.backlog.clone().try_acquire_many_owned(size as u32) else { return false };
        // Dropping the larger permit gives back what reading and writing needed.
        if let Some(part) = fragment.permit._total.split(size) {
            fragment.permit._total = part;
        }
        if let Some(part) = fragment.permit._payload.split(size) {
            fragment.permit._payload = part;
        }
        fragment.permit.backlog = Some(backlog);
        true
    }

    /// Room for one fragment read back for a receiver, which stalled sources never take.
    pub(crate) async fn reserve_delivery(&self) -> io::Result<OwnedSemaphorePermit> {
        self.total
            .clone()
            .acquire_many_owned(FRAGMENT_BYTES as u32 + 128)
            .await
            .map_err(|_| io::ErrorKind::BrokenPipe.into())
    }

    async fn reserve_payload(&self, bytes: u32) -> io::Result<BufferReservation> {
        let payload = self.payload.clone().acquire_many_owned(bytes).await.map_err(|_| io::ErrorKind::BrokenPipe)?;
        let total = self.total.clone().acquire_many_owned(bytes).await.map_err(|_| io::ErrorKind::BrokenPipe)?;
        Ok(BufferReservation { _total: total, _payload: payload, backlog: None })
    }

    async fn reserve_reader(&self) -> io::Result<BufferReservation> {
        self.reserve_payload(8192).await
    }
}

/// A byte fragment and the position after it in its source.
pub struct Fragment {
    /// Source bytes, never larger than one fragment.
    pub bytes: Vec<u8>,
    /// Byte position immediately after the fragment.
    pub position: u64,
    /// Whether this fragment ends at a complete source line.
    pub complete: bool,
    permit: BufferReservation,
}

impl Fragment {
    /// The bytes a fragment is charged while it only waits in memory.
    pub(crate) fn memory(&self) -> usize {
        self.bytes.len() + 128
    }
}

/// Reads a stream in bounded fragments without decoding its contents.
pub async fn read_fragments<R: AsyncBufRead + Unpin>(
    mut source: R,
    mut position: u64,
    sender: mpsc::Sender<Fragment>,
    budget: BufferBudget,
) -> io::Result<()> {
    let _reader = budget.reserve_reader().await?;
    let mut complete = true;
    let mut carry = Vec::new();
    loop {
        let permit = budget.reserve().await?;
        let available = source.fill_buf().await?;
        if available.is_empty() {
            return if complete && carry.is_empty() { Ok(()) } else { Err(io::ErrorKind::UnexpectedEof.into()) };
        }
        if !carry.is_empty() {
            let byte = *available.first().ok_or(io::ErrorKind::InvalidData)?;
            carry.push(byte);
            source.consume(1);
            match std::str::from_utf8(&carry) {
                Ok(_) => {
                    let bytes = std::mem::take(&mut carry);
                    position = position.checked_add(bytes.len() as u64).ok_or(io::ErrorKind::InvalidData)?;
                    complete = false;
                    sender
                        .send(Fragment { bytes, position, complete, permit })
                        .await
                        .map_err(|_| io::ErrorKind::BrokenPipe)?;
                }
                Err(error) if error.error_len().is_none() && carry.len() < 4 => {}
                Err(_) => return Err(io::ErrorKind::InvalidData.into()),
            }
            continue;
        }
        let limit = available.len().min(FRAGMENT_BYTES);
        let part = available.get(..limit).ok_or(io::ErrorKind::InvalidData)?;
        let count = part.iter().position(|byte| *byte == b'\n').map_or(limit, |at| at + 1);
        let part = part.get(..count).ok_or(io::ErrorKind::InvalidData)?;
        let count = match std::str::from_utf8(part) {
            Ok(_) => count,
            Err(error) if error.error_len().is_none() && error.valid_up_to() > 0 => error.valid_up_to(),
            Err(error) if error.error_len().is_none() => {
                carry.extend_from_slice(part);
                let count = part.len();
                source.consume(count);
                continue;
            }
            Err(_) => return Err(io::ErrorKind::InvalidData.into()),
        };
        let bytes = part.get(..count).ok_or(io::ErrorKind::InvalidData)?.to_vec();
        complete = bytes.last() == Some(&b'\n');
        source.consume(count);
        position = position.checked_add(count as u64).ok_or(io::ErrorKind::InvalidData)?;
        sender.send(Fragment { bytes, position, complete, permit }).await.map_err(|_| io::ErrorKind::BrokenPipe)?;
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[tokio::test]
    async fn saturated_payload_still_leaves_room_for_control() -> io::Result<()> {
        let budget = BufferBudget::default();
        let mut held = Vec::new();
        while budget.payload.available_permits() >= CHARGE as usize {
            held.push(budget.reserve().await?);
        }
        let control = budget.reserve_control().await?;
        assert!(budget.used() <= BUFFER_LIMIT);
        drop(control);
        drop(held);
        assert_eq!(budget.used(), 0);
        Ok(())
    }
}
