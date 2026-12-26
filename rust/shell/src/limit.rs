//! How much of a line is read.

/// What a line may hold at most before it is refused.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Limit {
    /// The bytes of a line.
    SourceBytes,
    /// The commands in a line.
    Segments,
    /// The commands inside each other, such as subshells and substitutions.
    Depth,
    /// The function definitions inside each other.
    Definitions,
    /// The substitutions inside each other while the line is cut into tokens.
    LexingDepth,
}

impl Limit {
    /// The largest count that is still read.
    pub const fn most(self) -> usize {
        match self {
            Self::SourceBytes => 65_536,
            Self::Segments => 1_024,
            Self::Depth => 32,
            Self::Definitions => 256,
            Self::LexingDepth => 64,
        }
    }

    /// Whether the count goes past this limit.
    pub const fn is_passed_by(self, count: usize) -> bool {
        count > self.most()
    }
}
