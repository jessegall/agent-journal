//! Git markers and ignore rules read beside the files they describe.

use std::fs::File;
use std::io::Read;
use std::os::fd::OwnedFd;
use std::path::Path;

use regex::bytes::{Regex, RegexSet, RegexSetBuilder};
use rustix::fs::{AtFlags, FileType, Mode, fstat, openat, statat};

use crate::place::GIT;
use crate::project::{FILE, FOLDER};

const MARKER_BYTES: u64 = 4096;
const IGNORE_BYTES: u64 = 64 * 1024;
const EXCLUDE: &str = ".git/info/exclude";
const IGNORE: &str = ".gitignore";

/// Whether this folder starts a different checkout.
pub(crate) fn is_checkout(folder: &OwnedFd) -> bool {
    let Ok(status) = statat(folder, GIT, AtFlags::SYMLINK_NOFOLLOW) else { return false };

    match FileType::from_raw_mode(status.st_mode) {
        FileType::Directory => true,
        FileType::RegularFile => {
            let Some(marker) = small_file(folder, GIT, MARKER_BYTES) else { return false };
            let Some(gitdir) = marker.trim_end_matches(['\r', '\n']).strip_prefix("gitdir: ") else { return false };

            if gitdir.is_empty() || gitdir.contains(['\n', '\r', '\0']) {
                return false;
            }

            let mut steps = Path::new(gitdir).iter().rev();

            steps.next();

            steps.find(|step| *step == "worktrees" || *step == "modules") != Some("modules".as_ref())
        }
        _ => false,
    }
}

/// Whether a change can alter the set of searchable paths.
pub(crate) fn changes_scope(path: &str) -> bool {
    path == EXCLUDE || matches!(path.rsplit('/').next(), Some(GIT | IGNORE))
}

/// Reads a small regular file without following links.
fn small_file(folder: &OwnedFd, name: &str, limit: u64) -> Option<String> {
    let file = openat(folder, name, FILE, Mode::empty()).ok()?;
    let status = fstat(&file).ok()?;

    if FileType::from_raw_mode(status.st_mode) != FileType::RegularFile {
        return None;
    }

    let mut bytes = Vec::new();
    File::from(file).take(limit + 1).read_to_end(&mut bytes).ok()?;

    if bytes.len() as u64 > limit {
        return None;
    }

    // Git patterns are byte strings, so keep valid rules even if another line has non-UTF-8 bytes.
    let lines = bytes.split_inclusive(|&byte| byte == b'\n').filter_map(|line| std::str::from_utf8(line).ok());

    Some(lines.collect())
}

/// The exclude file kept inside the project root's Git directory.
fn exclude(folder: &OwnedFd) -> Option<String> {
    let git = openat(folder, GIT, FOLDER, Mode::empty()).ok()?;
    let info = openat(&git, "info", FOLDER, Mode::empty()).ok()?;

    small_file(&info, "exclude", IGNORE_BYTES)
}

/// The ignore patterns of one folder, in the order Git applies them.
#[derive(Debug)]
pub(crate) struct IgnoreRules {
    paths: RegexSet,
    rules: Vec<Rule>,
}

#[derive(Debug)]
struct Rule {
    directory_only: bool,
    ignored: bool,
}

impl IgnoreRules {
    /// Loads the local rules and, at the root, Git's lower-priority exclude file.
    pub(crate) fn read(folder: &OwnedFd, is_root: bool) -> Option<Self> {
        let exclude = is_root.then(|| exclude(folder)).flatten();
        let local = small_file(folder, IGNORE, IGNORE_BYTES);
        let lines = exclude.iter().chain(&local).flat_map(|text| text.lines());
        let (mut patterns, mut rules): (Vec<_>, Vec<_>) = lines.filter_map(pattern).unzip();

        if patterns.is_empty() {
            return None;
        }

        let build = |patterns: &[String]| RegexSetBuilder::new(patterns).size_limit(1024 * 1024).build();
        let paths = match build(&patterns) {
            Ok(paths) => paths,
            Err(regex::Error::Syntax(_)) => {
                (patterns, rules) =
                    patterns.into_iter().zip(rules).filter(|(pattern, _)| Regex::new(pattern).is_ok()).unzip();
                build(&patterns).ok()?
            }
            Err(_) => return None,
        };

        Some(Self { paths, rules })
    }

    /// The last applicable rule, when this folder has a rule for the path.
    pub(crate) fn ignores(&self, path: &str, is_directory: bool) -> Option<bool> {
        self.paths
            .matches(path.as_bytes())
            .into_iter()
            .filter_map(|at| self.rules.get(at))
            .rfind(|rule| is_directory || !rule.directory_only)
            .map(|rule| rule.ignored)
    }
}

/// Translates one Git pattern, keeping slash and directory rules separate.
fn pattern(line: &str) -> Option<(String, Rule)> {
    let mut end = line.len();

    while let Some(before) = line.get(..end).and_then(|line| line.strip_suffix(' ')) {
        if before.bytes().rev().take_while(|&byte| byte == b'\\').count() % 2 == 1 {
            break;
        }

        end = before.len();
    }

    let line = line.get(..end)?;

    if line.is_empty() || line.starts_with('#') {
        return None;
    }

    let ignored = !line.starts_with('!');
    let line = line.strip_prefix('!').unwrap_or(line);
    let directory_only = line.ends_with('/');
    let line = line.strip_suffix('/').unwrap_or(line);
    let anchored = line.contains('/');
    let line = line.strip_prefix('/').unwrap_or(line);

    if line.is_empty() {
        return None;
    }

    let mut regex = String::from(r"(?-u)\A");

    if !anchored {
        regex.push_str(r"(?:[^/]+/)*");
    }

    glob(line, &mut regex)?;
    regex.push_str(r"\z");

    Some((regex, Rule { directory_only, ignored }))
}

/// Appends a Git glob to a byte regex.
fn glob(glob: &str, regex: &mut String) -> Option<()> {
    let mut signs = glob.chars().peekable();
    let mut after_slash = true;

    while let Some(sign) = signs.next() {
        match sign {
            '\\' => regex.push_str(&regex::escape(&signs.next()?.to_string())),
            '?' => regex.push_str("[^/]"),
            '*' => {
                let mut stars = 1;

                while signs.next_if_eq(&'*').is_some() {
                    stars += 1;
                }

                if stars == 2 && after_slash && signs.next_if_eq(&'/').is_some() {
                    regex.push_str("(?:[^/]+/)*");

                    continue;
                }

                regex.push_str(if stars == 2 && after_slash && signs.peek().is_none() { "(?s:.*)" } else { "[^/]*" });
            }
            '[' => {
                regex.push_str(&class(&mut signs)?);
            }
            sign => regex.push_str(&regex::escape(&sign.to_string())),
        }

        after_slash = sign == '/';
    }

    Some(())
}

/// Translates a Git bracket expression, including named POSIX classes.
fn class(signs: &mut std::iter::Peekable<std::str::Chars<'_>>) -> Option<String> {
    let mut class = String::from("[[");

    if signs.next_if(|sign| matches!(sign, '!' | '^')).is_some() {
        class.push('^');
    }

    if signs.next_if_eq(&']').is_some() {
        class.push_str(r"\]");
    }

    while let Some(sign) = signs.next() {
        match sign {
            ']' => {
                class.push_str("]&&[^/]]");

                return Some(class);
            }
            '\\' => class.push_str(&regex::escape(&signs.next()?.to_string())),
            '[' if signs.next_if_eq(&':').is_some() => {
                let name: String = signs.by_ref().take_while(|&sign| sign != ':').collect();

                if !matches!(
                    name.as_str(),
                    "alnum"
                        | "alpha"
                        | "blank"
                        | "cntrl"
                        | "digit"
                        | "graph"
                        | "lower"
                        | "print"
                        | "punct"
                        | "space"
                        | "upper"
                        | "xdigit"
                ) || signs.next() != Some(']')
                {
                    return None;
                }

                class.push_str(&format!("[:{name}:]"));
            }
            '-' => class.push('-'),
            sign => class.push_str(&regex::escape(&sign.to_string())),
        }
    }

    None
}
