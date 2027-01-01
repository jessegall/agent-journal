//! Whether a path answers what was typed, and how well.

/// Where a match stands in the order: the lower, the better. The first five are of the name of a file, the rest of its
/// whole path.
const WHOLE: u8 = 0;
const PREFIX: u8 = 1;
const INITIALS: u8 = 2;
const PART: u8 = 3;
const LETTERS: u8 = 4;
const IN_PATH: u8 = 5;

/// One word of what was typed: as written, and in small letters.
#[derive(Debug)]
struct Word {
    written: Vec<char>,
    small: Vec<char>,
}

/// What was typed. A path such as `Code/Jobs/readpr` names folders in their order and then the file.
#[derive(Debug)]
pub(crate) struct Query {
    folders: Vec<Word>,
    words: Vec<Word>,
}

/// How well one path answers, and which of its letters were typed. The order of these is the order of the rows.
#[derive(Debug, Eq, PartialEq)]
pub(crate) struct Match {
    /// The worst way one of the words was found.
    pub tier: u8,
    /// How many letters stand between the typed ones.
    pub gaps: usize,
    /// Whether a typed letter has another case.
    pub is_other_case: bool,
    /// The places of the typed letters, counted in letters from the start of the path.
    pub marks: Vec<usize>,
}

/// A path, taken apart once for all words.
struct Path {
    written: Vec<char>,
    small: Vec<char>,
    name_from: usize,
}

impl Query {
    /// What the text asks for; none when nothing in it can match.
    pub(crate) fn of(text: &str) -> Option<Self> {
        let mut folders = Vec::new();
        let mut words = Vec::new();

        for typed in text.split_whitespace() {
            let mut steps: Vec<&str> = typed.split('/').collect();
            let last = steps.pop().unwrap_or_default();

            folders.extend(steps.into_iter().filter(|step| !step.is_empty()).map(Word::of));

            if !last.is_empty() {
                words.push(Word::of(last));
            }
        }

        if folders.is_empty() && words.is_empty() { None } else { Some(Self { folders, words }) }
    }

    /// How the path answers; none when a folder or a word of the query is not in it.
    pub(crate) fn matches(&self, path: &str) -> Option<Match> {
        let path = Path::of(path);
        let mut found = Match { tier: WHOLE, gaps: 0, is_other_case: false, marks: Vec::new() };
        let mut from = 0;

        for folder in &self.folders {
            let (at, end) = path.folder_holding(folder, from)?;

            found.mark(&path, folder, (at..at + folder.small.len()).collect());
            from = end;
        }

        for word in &self.words {
            let (tier, gaps, marks) = path.find(word)?;

            found.tier = found.tier.max(tier);
            found.gaps += gaps;
            found.mark(&path, word, marks);
        }

        found.marks.sort_unstable();
        found.marks.dedup();

        Some(found)
    }
}

impl Match {
    fn mark(&mut self, path: &Path, word: &Word, marks: Vec<usize>) {
        self.is_other_case |=
            marks.iter().zip(&word.written).any(|(mark, typed)| path.written.get(*mark) != Some(typed));
        self.marks.extend(marks);
    }
}

impl Word {
    fn of(text: &str) -> Self {
        Self { written: text.chars().collect(), small: text.chars().map(small).collect() }
    }
}

impl Path {
    fn of(path: &str) -> Self {
        let written: Vec<char> = path.chars().collect();
        let name_from = written.iter().rposition(|sign| *sign == '/').map_or(0, |at| at + 1);

        Self { small: written.iter().copied().map(small).collect(), written, name_from }
    }

    /// Where the first folder from here on holds the word, and where that folder ends.
    fn folder_holding(&self, word: &Word, from: usize) -> Option<(usize, usize)> {
        let mut start = from;

        while start < self.name_from {
            let folder = self.small.get(start..)?;
            let length = folder.iter().position(|sign| *sign == '/')?;

            if let Some(at) = part_in(folder.get(..length)?, &word.small) {
                return Some((start + at, start + length + 1));
            }

            start += length + 1;
        }

        None
    }

    /// The best way the word stands in the name, or else in the whole path: its tier, its gaps and its places.
    fn find(&self, word: &Word) -> Option<(u8, usize, Vec<usize>)> {
        let name = self.small.get(self.name_from..)?;
        let length = word.small.len();
        let at_name = |start: usize| (self.name_from + start..self.name_from + start + length).collect();
        let stem = name.iter().rposition(|sign| *sign == '.').filter(|dot| *dot > 0);

        if name == word.small.as_slice() || stem.and_then(|dot| name.get(..dot)) == Some(word.small.as_slice()) {
            return Some((WHOLE, 0, at_name(0)));
        }

        if name.starts_with(&word.small) {
            return Some((PREFIX, 0, at_name(0)));
        }

        if let Some(marks) = self.initials(word) {
            return Some((INITIALS, 0, marks));
        }

        if let Some(start) = part_in(name, &word.small) {
            return Some((PART, 0, at_name(start)));
        }

        if let Some((gaps, marks)) = letters_in(name, &word.small) {
            return Some((LETTERS, gaps, marks.into_iter().map(|mark| mark + self.name_from).collect()));
        }

        if let Some(start) = part_in(&self.small, &word.small) {
            return Some((IN_PATH + PART, 0, (start..start + length).collect()));
        }

        letters_in(&self.small, &word.small).map(|(gaps, marks)| (IN_PATH + LETTERS, gaps, marks))
    }

    /// The places of the word when it spells the first letters of words of the name that follow each other.
    fn initials(&self, word: &Word) -> Option<Vec<usize>> {
        let begins: Vec<usize> = (self.name_from..self.written.len()).filter(|at| self.begins_word(*at)).collect();

        begins.windows(word.small.len()).find_map(|run| {
            let spells = run.iter().zip(&word.small).all(|(at, sign)| self.small.get(*at) == Some(sign));

            spells.then(|| run.to_vec())
        })
    }

    /// Whether a word of the name begins here, as in `readFiles`, `read_files` and `HTTPServer`.
    fn begins_word(&self, at: usize) -> bool {
        let Some(sign) = self.written.get(at).copied() else { return false };
        let before = at.checked_sub(1).and_then(|at| self.written.get(at)).copied();
        let after = self.written.get(at + 1).copied();

        sign.is_alphanumeric()
            && before.is_none_or(|before| {
                !before.is_alphanumeric()
                    || (sign.is_uppercase()
                        && (!before.is_uppercase() || after.is_some_and(|after| after.is_lowercase())))
                    || (sign.is_ascii_digit() && !before.is_ascii_digit())
            })
    }
}

/// One letter in small, so places stay the same in both spellings.
fn small(sign: char) -> char {
    sign.to_lowercase().next().unwrap_or(sign)
}

fn part_in(text: &[char], part: &[char]) -> Option<usize> {
    if part.is_empty() {
        return None;
    }

    text.windows(part.len()).position(|window| window == part)
}

/// The places of the letters in their order, those with the fewest gaps.
fn letters_in(text: &[char], letters: &[char]) -> Option<(usize, Vec<usize>)> {
    let first = letters.first()?;
    let mut best: Option<(usize, Vec<usize>)> = None;

    for (start, _) in text.iter().enumerate().filter(|(_, sign)| *sign == first) {
        let mut marks = Vec::with_capacity(letters.len());
        let mut at = start;

        for letter in letters {
            let Some(next) = text.get(at..).and_then(|rest| rest.iter().position(|sign| sign == letter)) else {
                return best;
            };

            marks.push(at + next);
            at += next + 1;
        }

        let gaps = at - start - letters.len();

        if best.as_ref().is_none_or(|(least, _)| gaps < *least) {
            best = Some((gaps, marks));
        }
    }

    best
}
