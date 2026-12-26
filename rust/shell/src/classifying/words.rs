//! The arguments of a call, read one after another.

use std::borrow::Cow;

/// The text of an argument; none for one that is only known when the line runs.
pub(super) type Word<'a> = Option<Cow<'a, [u8]>>;

/// The arguments of a call with a place between them that moves on.
#[derive(Clone, Copy, Debug)]
pub(super) struct Words<'w, 'a> {
    words: &'w [Word<'a>],
    position: usize,
}

impl<'w, 'a> Words<'w, 'a> {
    /// The place before the first of these arguments.
    pub fn new(words: &'w [Word<'a>]) -> Self {
        Self { words, position: 0 }
    }

    /// Whether every argument was read.
    pub fn is_at_end(&self) -> bool {
        self.position >= self.words.len()
    }

    /// The text of the next argument; none when there is none, or it is only known when the line runs.
    pub fn text(&self) -> Option<&'w [u8]> {
        self.words.get(self.position)?.as_deref()
    }

    /// Whether the next argument is one of these texts.
    pub fn is_at(&self, texts: &[&str]) -> bool {
        self.text().is_some_and(|text| is_one_of(text, texts))
    }

    /// Whether the next argument is written as an option: with a `-` and something after it.
    pub fn is_at_option(&self) -> bool {
        self.text().is_some_and(|text| text.len() > 1 && text.starts_with(b"-"))
    }

    /// Moves on by so many arguments.
    pub fn advance(&mut self, count: usize) {
        self.position = self.position.saturating_add(count);
    }

    /// The arguments that are left.
    pub fn rest(&self) -> &'w [Word<'a>] {
        self.words.get(self.position..).unwrap_or_default()
    }

    /// Whether the text of every argument is known before the line runs.
    pub fn are_written_out(&self) -> bool {
        self.words.iter().all(Option::is_some)
    }

    /// The arguments after the next one up to one of these texts, which becomes the next one.
    pub fn take_until(&mut self, texts: &[&str]) -> Option<&'w [Word<'a>]> {
        let (_, after) = self.rest().split_first()?;
        let count = after.iter().position(|word| word.as_deref().is_some_and(|text| is_one_of(text, texts)))?;
        self.advance(count + 1);

        after.get(..count)
    }

    /// Whether the arguments that are left start with these texts.
    pub fn start_with(&self, texts: &[String]) -> bool {
        let rest = self.rest();

        rest.len() >= texts.len() && rest.iter().zip(texts).all(|(word, text)| word.as_deref() == Some(text.as_bytes()))
    }
}

/// Whether the text is one of the others.
pub(crate) fn is_one_of(text: &[u8], texts: &[&str]) -> bool {
    texts.iter().any(|other| other.as_bytes() == text)
}
