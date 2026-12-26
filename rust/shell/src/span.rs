//! A stretch of a line.

/// The stretch of a line between two offsets, counted in bytes.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub struct Span {
    /// The offset of its first byte.
    pub start: usize,
    /// The offset after its last byte.
    pub end: usize,
}

impl Span {
    /// The stretch between two offsets.
    pub fn new(start: usize, end: usize) -> Self {
        Self { start, end }
    }

    /// The bytes of the source in this stretch; none when it lies outside the source.
    pub fn slice(self, source: &[u8]) -> &[u8] {
        source.get(self.start..self.end).unwrap_or_default()
    }

    /// The stretch from the start of this one to the end of the other.
    pub fn through(self, other: Self) -> Self {
        Self::new(self.start, other.end)
    }
}
