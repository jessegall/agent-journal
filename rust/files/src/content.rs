//! What a text holds that keeps it closed, whatever its file is called.

/// How the tools that write a dump of a database begin it.
const DUMP_BEGINNINGS: [&str; 6] = [
    "-- postgresql database",
    "-- mysql dump",
    "-- mariadb dump",
    "-- phpmyadmin sql dump",
    "/*m!999999",
    "pragma foreign_keys=off;",
];

/// How many bytes a dump says it in.
const BEGINNING_BYTES: usize = 1_000;

/// How a key in text begins, and how that line can go on before it ends.
const KEY_BEGINS: &str = "-----BEGIN ";
const KEY_NAMES: [&str; 2] = ["PRIVATE KEY-----", "PRIVATE KEY BLOCK-----"];

/// The most bytes between the two, such as `RSA` or `OPENSSH`.
const KEY_SORT_BYTES: usize = 20;

/// The least signs of a key in a text around it. A name of a key without one is ordinary code.
const KEY_SIGNS_LEAST: usize = 40;

/// Whether the text is a key, holds one, or is a dump of a database with its rows. A dump of the tables alone is code.
pub(crate) fn is_private_text(text: &str) -> bool {
    is_dump_with_rows(text) || holds_private_key(text)
}

fn is_dump_with_rows(text: &str) -> bool {
    let bytes = text.as_bytes();
    let beginning = String::from_utf8_lossy(bytes.get(..BEGINNING_BYTES).unwrap_or(bytes)).to_lowercase();

    DUMP_BEGINNINGS.iter().any(|known| beginning.contains(known)) && text.lines().any(is_row)
}

/// Whether the line puts rows in a table.
fn is_row(line: &str) -> bool {
    let line = line.trim_start().to_lowercase();

    line.starts_with("insert into ") || (line.starts_with("copy ") && line.contains(" from stdin"))
}

fn holds_private_key(text: &str) -> bool {
    text.match_indices(KEY_BEGINS).any(|(place, _)| {
        let Some((before, key)) = text.split_at_checked(place) else {
            return false;
        };
        let Some(rest) = key.strip_prefix(KEY_BEGINS).and_then(after_key_name) else {
            return false;
        };
        let line_before = before.rsplit('\n').next().unwrap_or_default();

        line_before.trim().is_empty() || begins_with_key_signs(rest)
    })
}

/// What stands after the name of the key; none when this begins something else, such as a certificate.
fn after_key_name(text: &str) -> Option<&str> {
    KEY_NAMES.iter().find_map(|name| {
        let bytes = text.as_bytes();
        let near = bytes.get(..KEY_SORT_BYTES + name.len()).unwrap_or(bytes);
        let place = near.windows(name.len()).position(|signs| signs == name.as_bytes())?;

        text.get(place + name.len()..)
    })
}

/// Whether a key follows, as it stands in a value of JSON or a string of code, with its line ends written out.
fn begins_with_key_signs(text: &str) -> bool {
    let written = text.trim_start_matches("\\r").trim_start_matches("\\n").trim_start();
    let signs = written.bytes().take_while(|sign| sign.is_ascii_alphanumeric() || b"+/=".contains(sign)).count();

    signs >= KEY_SIGNS_LEAST
}
