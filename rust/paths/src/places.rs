//! Paths, worked out without looking at the disk.

/// The path from the folder, each step to the same folder or to the one above worked out. A whole path stays whole.
pub fn from_folder(path: &str, folder: &str) -> String {
    let joined = if path.starts_with(['/', '~']) { path.to_owned() } else { format!("{folder}/{path}") };
    let steps = steps_of(&joined);

    if joined.starts_with('/') { format!("/{steps}") } else { steps }
}

/// The path from the root, each step to the same folder or to the one above worked out.
pub fn from_root(path: &str) -> String {
    format!("/{}", steps_of(path))
}

/// The letters a Mac opens a file of plain letters by, each with those letters.
const SPELLINGS: [(char, &str); 9] = [
    ('ſ', "s"),
    ('ß', "ss"),
    ('ﬀ', "ff"),
    ('ﬁ', "fi"),
    ('ﬂ', "fl"),
    ('ﬃ', "ffi"),
    ('ﬄ', "ffl"),
    ('ﬅ', "st"),
    ('ﬆ', "st"),
];

/// The path as it is compared: its steps worked out, in small letters, each special letter as the plain ones it opens.
pub fn comparable(path: &str) -> String {
    let steps = steps_of(path);

    folded(&if path.starts_with('/') { format!("/{steps}") } else { steps })
}

/// The text in small letters, each special letter as the plain ones it opens.
pub fn folded(text: &str) -> String {
    let lower = text.to_lowercase();

    if lower.is_ascii() {
        return lower;
    }

    lower.chars().fold(String::with_capacity(lower.len()), |mut folded, sign| {
        match SPELLINGS.iter().find(|(special, _)| *special == sign) {
            Some((_, plain)) => folded.push_str(plain),
            None => folded.push(sign),
        }

        folded
    })
}

/// How many bytes of the text spell the start, which is folded already; none when it does not begin so.
pub fn spelled_length(text: &str, start: &str) -> Option<usize> {
    let mut left = start;

    for (place, sign) in text.char_indices() {
        if left.is_empty() {
            return Some(place);
        }

        left = if sign.is_ascii() {
            left.strip_prefix(sign.to_ascii_lowercase())?
        } else {
            left.strip_prefix(folded(sign.encode_utf8(&mut [0; 4])).as_str())?
        };
    }

    left.is_empty().then_some(text.len())
}

/// Whether the path is the folder or lies in it.
pub fn is_in(folder: &str, path: &str) -> bool {
    let folder = folder.trim_end_matches('/');

    path.strip_prefix(folder).is_some_and(|rest| rest.is_empty() || rest.starts_with('/'))
}

fn steps_of(path: &str) -> String {
    let mut steps = Vec::new();

    for step in path.split('/') {
        match step {
            "" | "." => {}
            ".." => {
                steps.pop();
            }
            step => steps.push(step),
        }
    }

    steps.join("/")
}
