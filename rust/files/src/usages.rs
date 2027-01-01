//! Where the name at one place of a PHP file is declared and used. It reads the files a slice at a time and parses
//! only those that hold the name. It keeps no index.

use std::sync::atomic::Ordering;

use serde::Serialize;

use crate::names::Names;
use crate::parser::Parser;
use crate::place::Place;
use crate::search::Lists;
use crate::slice::{Slice, Step};
use crate::symbols::{Doubt, Occurrence, Role, Target};
use crate::text::preview;
use crate::{FileRead, Project, Refusal, symbols};

/// The most places of one answer.
const ROWS_MOST: usize = 50;

/// The most bytes the rows of one answer take.
const ROWS_BYTES_MOST: usize = 60_000;

/// The most files one question parses.
const PARSED_MOST: usize = 100;

/// What is asked about the name at a place.
#[derive(Clone, Debug, Eq, PartialEq)]
pub struct SoughtUsages {
    /// The version of this question.
    pub version: u32,
    /// The file the name stands in.
    pub path: String,
    /// Its line, counted from one.
    pub line: usize,
    /// Its place in the line, counted as a browser counts a text.
    pub column: usize,
    /// Which of the meanings is asked.
    pub choice: usize,
    /// Where an earlier answer ended.
    pub cursor: Option<String>,
}

/// One place where the name is declared or used.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
pub struct Usage {
    /// The file.
    pub path: String,
    /// The line, counted from one.
    pub line: usize,
    /// The line or the part of it around the name.
    pub text: String,
    /// The first and the last place of the name in that text, counted as a browser counts.
    pub marks: Vec<usize>,
    /// What the name does there.
    pub role: &'static str,
    /// Why it is not sure that it means the same, when it is not.
    pub doubt: Option<&'static str>,
}

/// What a slice of the search found.
#[derive(Clone, Debug, Default, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Usages {
    /// What the name can mean; more than one asks for a choice, and none means no name stands there.
    pub subjects: Vec<String>,
    /// The places found in this slice.
    pub rows: Vec<Usage>,
    /// Where the search goes on; none once every file is read.
    pub next: Option<String>,
    /// How many files lie before that place.
    pub searched: usize,
    /// How many files are read in all, as far as they are listed.
    pub total: usize,
    /// How many files of this slice were too large or no text.
    pub skipped: usize,
    /// Whether the list of files is not whole yet.
    pub is_reading: bool,
    /// Whether a limit left files or names out.
    pub is_cut: bool,
}

impl Project {
    /// The next places where the name at this place is declared and used.
    pub fn usages(&self, sought: &SoughtUsages) -> Result<Usages, Refusal> {
        if sought.version > crate::NAMES_VERSION {
            return Err(Refusal::NotAble);
        }

        let place = Place::of(&sought.path, &self.private_names)?;
        let (_, folders) = place.steps().split_last().ok_or(Refusal::Missing)?;
        self.search_parent(folders, &mut Names::new(true))?;

        let FileRead::Text { text, .. } = self.read(&sought.path)? else {
            return Err(Refusal::Binary);
        };
        // One child for this lookup, started when there is something to parse.
        let mut parser = None;
        let family = symbols::family_of(&sought.path);
        let targets = if family.is_empty() {
            Vec::new()
        } else {
            targets_at(self.parsed(&mut parser, &sought.path, &text)?, &text, sought.line, sought.column)
        };
        let mut found = Usages { subjects: targets.iter().map(written).collect(), ..Usages::default() };
        let Some(target) = targets.get(sought.choice) else {
            return Ok(found);
        };

        let mut lists = self.lists();
        let Lists { plain, .. } = &mut *lists;
        let names = self.listed(plain, false);

        let near = sought.path.rsplit_once('/').map_or("", |(parent, _)| parent);
        let asked = Asked { target, endings: family, near, cursor: sought.cursor.as_deref() };

        self.places(&mut parser, names, &asked, &mut found)?;

        Ok(found)
    }

    /// The names of this source, from the child of this lookup.
    fn parsed(&self, parser: &mut Option<Parser>, path: &str, text: &str) -> Result<symbols::Names, Refusal> {
        if parser.is_none() {
            self.parsers.fetch_add(1, Ordering::Relaxed);
            *parser = self.parser.as_ref().and_then(Parser::start);
        }

        self.files_parsed.fetch_add(1, Ordering::Relaxed);
        parser.as_mut().and_then(|parser| parser.names(path, text)).ok_or(Refusal::Unreadable)
    }

    fn places(
        &self,
        parser: &mut Option<Parser>,
        names: &Names,
        asked: &Asked<'_>,
        found: &mut Usages,
    ) -> Result<(), Refusal> {
        let &Asked { target, endings, near, cursor } = asked;

        found.is_reading = !names.waiting.is_empty();
        found.is_cut = names.is_cut;

        // The files are read in their order, so the list has to be whole first.
        if found.is_reading {
            found.next = cursor.map(str::to_owned);
            found.total = names.files.len();

            return Ok(());
        }

        let word = short(target).to_lowercase();
        let slice = Slice { folder: "", near: Some(near), cursor, endings, heavy_most: PARSED_MOST };
        let mut size = 0;
        let mut failed = None;

        let reached = self.each_file(names, &slice, |path, text, after| {
            if !text.to_lowercase().contains(&word) {
                return Step::Done { is_heavy: false };
            }

            let parsed = match self.parsed(parser, path, text) {
                Ok(parsed) => parsed,
                Err(refusal) => {
                    failed = Some(refusal);

                    return Step::Full(after);
                }
            };
            let lines: Vec<&str> = text.lines().collect();
            let places = parsed.occurrences.iter().filter_map(|place| Some((place, meant(target, place)?)));

            found.is_cut |= parsed.is_partial;

            for (given, (place, doubt)) in places.enumerate().skip(after) {
                let Some(row) = lines.get(place.line).map(|line| row(path, line, place, doubt)) else { continue };

                size += row.text.len() + row.path.len() + 64;

                if found.rows.len() == ROWS_MOST || size > ROWS_BYTES_MOST {
                    return Step::Full(given);
                }

                found.rows.push(row);
            }

            Step::Done { is_heavy: true }
        });

        found.next = reached.next;
        found.searched = reached.searched;
        found.total = reached.total;
        found.skipped = reached.skipped;

        failed.map_or(Ok(()), Err)
    }
}

/// What is looked for in the files.
struct Asked<'a> {
    target: &'a Target,
    endings: &'a [&'a str],
    near: &'a str,
    cursor: Option<&'a str>,
}

/// What the name at this place can mean.
fn targets_at(parsed: symbols::Names, text: &str, line: usize, column: usize) -> Vec<Target> {
    let Some(at) = line.checked_sub(1).and_then(|line| Some((line, byte_at(text.lines().nth(line)?, column)))) else {
        return Vec::new();
    };
    let mut targets = Vec::new();

    for place in parsed.occurrences {
        if place.line == at.0 && (place.start..=place.end).contains(&at.1) && !targets.contains(&place.target) {
            targets.push(place.target);
        }
    }

    targets
}

/// The byte of this line where a browser's column stands.
fn byte_at(line: &str, column: usize) -> usize {
    let mut units = 0;

    for (byte, sign) in line.char_indices() {
        if units >= column {
            return byte;
        }

        units += sign.len_utf16();
    }

    line.len()
}

/// Whether this place means the name asked for, and why that is not sure.
fn meant(target: &Target, place: &Occurrence) -> Option<Option<Doubt>> {
    match (target, &place.target) {
        (Target::Class(sought), Target::Class(found)) if sought.contains('#') => {
            if meets(sought, found) {
                return Some(place.doubt);
            }

            // A package or short path may mean the file asked for.
            let is_namesake = sought.rsplit('#').next() == found.rsplit('#').next();

            (is_namesake && place.doubt == Some(Doubt::UnresolvedImport)).then_some(place.doubt)
        }
        (Target::Class(sought), Target::Class(found)) | (Target::Function(sought), Target::Function(found)) => {
            if sought.eq_ignore_ascii_case(found) {
                return Some(place.doubt);
            }

            // A name without a namespace may be an older spelling of the one asked for, or a global function.
            let is_bare = !found.contains('\\') && last(sought).eq_ignore_ascii_case(found);
            let falls_back = !sought.contains('\\') && place.role == Role::Call && last(found) == sought;

            (is_bare && place.role != Role::Definition || falls_back).then_some(Some(Doubt::NoNamespace))
        }
        (Target::Method { owner, name }, Target::Method { owner: other, name: called }) => {
            // PHP calls a method in any case; a script does not.
            let is_script = owner.as_deref().is_some_and(|owner| owner.contains('#'));
            let is_same = if is_script { name == called } else { name.eq_ignore_ascii_case(called) };

            owned(owner, other, place).filter(|_| is_same)
        }
        (Target::Property { owner, name }, Target::Property { owner: other, name: called })
        | (Target::Constant { owner, name }, Target::Constant { owner: other, name: called }) => {
            owned(owner, other, place).filter(|_| name == called)
        }
        _ => None,
    }
}

/// Whether two names of the form `places#name` can be the same one.
fn meets(sought: &str, found: &str) -> bool {
    let (Some((places, name)), Some((others, other))) = (sought.rsplit_once('#'), found.rsplit_once('#')) else {
        return false;
    };
    // A path written from further in names the same folder, such as `billing` for `src/billing`.
    let ends_in = |long: &str, short: &str| long.strip_suffix(short).is_some_and(|before| before.ends_with('/'));

    name == other
        && places.split('|').any(|place| {
            others.split('|').any(|one| {
                place == one || !place.is_empty() && !one.is_empty() && (ends_in(place, one) || ends_in(one, place))
            })
        })
}

fn owned(sought: &Option<String>, found: &Option<String>, place: &Occurrence) -> Option<Option<Doubt>> {
    match (sought, found) {
        (Some(sought), Some(found)) if sought.contains('#') => {
            (sought == found || meets(sought, found)).then_some(place.doubt)
        }
        (Some(sought), Some(found)) => sought.eq_ignore_ascii_case(found).then_some(place.doubt),
        _ => Some(Some(Doubt::UnknownReceiver)),
    }
}

fn last(name: &str) -> &str {
    name.rsplit('\\').next().unwrap_or(name)
}

/// The word a file has to hold to name this.
fn short(target: &Target) -> &str {
    match target {
        // What a module gives away as its default takes any name, so its own file name stands in the import.
        Target::Class(name) => match name.split_once('#') {
            Some((module, "default")) => {
                let file = module.rsplit('/').next().unwrap_or(module);

                file.strip_suffix(".vue").unwrap_or(file)
            }
            Some((_, given)) => given,
            None => last(name),
        },
        Target::Function(name) => last(name),
        Target::Method { name, .. } | Target::Property { name, .. } | Target::Constant { name, .. } => name,
    }
}

/// The target as a person reads it.
fn written(target: &Target) -> String {
    let whole = |name: &str| match name.split_once('#') {
        Some((module, "default")) => module.to_owned(),
        // A name that may come from several places is shown alone.
        Some((module, given)) if module.is_empty() || module.contains('|') => given.to_owned(),
        Some((module, given)) => format!("{given} · {module}"),
        None => name.to_owned(),
    };
    let member = |owner: &Option<String>, name: String| match owner {
        Some(owner) => format!("{}::{name}", whole(owner)),
        None => name,
    };

    match target {
        Target::Class(name) | Target::Function(name) => whole(name),
        Target::Method { owner, name } | Target::Constant { owner, name } => member(owner, name.clone()),
        Target::Property { owner, name } => {
            let is_script = owner.as_deref().is_some_and(|owner| owner.contains('#'));

            member(owner, if is_script { name.clone() } else { format!("${name}") })
        }
    }
}

fn row(path: &str, line: &str, place: &Occurrence, doubt: Option<Doubt>) -> Usage {
    let signs: Vec<char> = line.chars().collect();
    let sign_at = |byte: usize| line.char_indices().take_while(|(at, _)| *at < byte).count();
    let (start, end) = (sign_at(place.start), sign_at(place.end));
    let shown = preview(path, place.line + 1, &signs, start, &[(start, end)]);

    Usage {
        path: shown.path,
        line: shown.line,
        text: shown.text,
        marks: shown.marks,
        role: role_word(place.role),
        doubt: doubt.map(doubt_word),
    }
}

fn role_word(role: Role) -> &'static str {
    match role {
        Role::Definition => "definition",
        Role::Import => "import",
        Role::New => "new",
        Role::Type => "type",
        Role::Extends => "extends",
        Role::Trait => "trait",
        Role::Attribute => "attribute",
        Role::StaticCall => "static_call",
        Role::Call => "call",
        Role::Access => "access",
        Role::Named => "named",
    }
}

fn doubt_word(doubt: Doubt) -> &'static str {
    match doubt {
        Doubt::AmbiguousImport => "ambiguous_import",
        Doubt::DeclaredType => "declared_type",
        Doubt::UnknownReceiver => "unknown_receiver",
        Doubt::NoNamespace => "no_namespace",
        Doubt::UnresolvedImport => "unresolved_import",
    }
}
