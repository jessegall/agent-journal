//! A refusal that several rules share, told once with what each of them adds to it
//! (App\Engine\States\Data\SharedRefusalData).

use serde::Deserialize;

/// Where what the rules ask for together comes in a text.
const ITEMS: &str = "<<items>>";

/// Where the reasons come in a text.
const REASONS: &str = "<<reasons>>";

/// A refusal; rules with the same text are told as one.
#[derive(Clone, Debug, Deserialize, Eq, PartialEq)]
pub(crate) struct Shared {
    text: String,
    items: Vec<String>,
    #[serde(default)]
    reasons: Vec<String>,
}

impl Shared {
    /// Whether the other is told as one with this.
    pub(crate) fn is_of(&self, other: &Self) -> bool {
        self.text == other.text
    }

    /// Takes what the other adds, each item and reason once.
    pub(crate) fn add(&mut self, other: &Self) {
        add_new(&mut self.items, &other.items);
        add_new(&mut self.reasons, &other.reasons);
    }

    /// The refusal with the placeholder in its reasons filled in.
    pub(crate) fn naming(mut self, placeholder: &str, name: &str) -> Self {
        for reason in &mut self.reasons {
            *reason = reason.replace(placeholder, name);
        }

        self
    }

    /// The refusal as the agent reads it.
    pub(crate) fn told(&self) -> String {
        let reasons = if self.reasons.is_empty() { String::new() } else { format!(" ({})", self.reasons.join("; ")) };

        self.text.replace(ITEMS, &self.items.join(", ")).replace(REASONS, &reasons)
    }
}

fn add_new(kept: &mut Vec<String>, added: &[String]) {
    for value in added {
        if !kept.contains(value) {
            kept.push(value.clone());
        }
    }
}
