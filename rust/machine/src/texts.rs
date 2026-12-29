//! All the program says, from the one file that is built into it.

use std::collections::HashMap;

/// The file of the texts.
const FILE: &str = include_str!("../../../resources/machines/texts.json");

/// The texts by their keys.
pub struct Texts(HashMap<String, String>);

impl Default for Texts {
    fn default() -> Self {
        Self(serde_json::from_str(FILE).unwrap_or_default())
    }
}

impl Texts {
    /// The text of the key with each `:name` filled in; the key itself when there is none.
    pub fn of(&self, key: &str, values: &[(&str, &str)]) -> String {
        let text = self.0.get(key).map_or(key, String::as_str);

        values.iter().fold(text.to_owned(), |text, (name, value)| text.replace(&format!(":{name}"), value))
    }
}
