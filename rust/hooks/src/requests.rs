//! The two shapes of a request that change no file and nothing elsewhere, and the words by which a request may change
//! something that its files do not show. Every other request is judged as any command is.
//!
//! A shape knows each of its options: one it does not know, a shortened one included, makes the command none.

use crate::changes::{RunsOn, is_temporary_on};
use crate::places::from_folder;

/// The methods that change nothing where they go.
const SAFE_METHODS: [&str; 3] = ["GET", "HEAD", "OPTIONS"];

/// Where a request may write what it gets without making a file.
const DISCARDS: [&str; 3] = ["/dev/null", "/dev/stdout", "-"];

/// The hosts of the container a form is sent in.
const OWN_HOSTS: [&str; 3] = ["localhost", "127.0.0.1", "[::1]"];

/// An option of a shape: its short and long form, and whether a value follows it.
type Known = (Option<char>, &'static str, bool);

const CURL_GET: &[Known] = &[
    (Some('s'), "silent", false),
    (Some('S'), "show-error", false),
    (Some('f'), "fail", false),
    (Some('i'), "include", false),
    (Some('I'), "head", false),
    (Some('v'), "verbose", false),
    (Some('m'), "max-time", true),
    (Some('w'), "write-out", true),
    (Some('H'), "header", true),
    (Some('o'), "output", true),
];

const CURL_FORM: &[Known] = &[
    (Some('X'), "request", true),
    (Some('d'), "data", true),
    (None, "data-raw", true),
    (None, "data-urlencode", true),
    (None, "json", true),
    (Some('F'), "form", true),
    (Some('b'), "cookie", true),
    (Some('c'), "cookie-jar", true),
];

const WGET_GET: &[Known] = &[(Some('q'), "quiet", false), (Some('O'), "output-document", true)];

/// The letters of curl after which the rest of a word is their value.
const CURL_WITH_VALUE: &str = "AbcCdDeEFhHKmoPQrtTuUwxXyYz";

const HTTPIE_SHORT_WITH_VALUE: &str = "aAopPs";

const HTTPIE_LONG_WITH_VALUE: &[&str] = &[
    "output",
    "auth",
    "auth-type",
    "session",
    "session-read-only",
    "proxy",
    "timeout",
    "verify",
    "cert",
    "cert-key",
    "print",
    "style",
    "pretty",
    "max-redirects",
    "boundary",
    "bearer",
    "resolve",
    "unix-socket",
];

/// The words of a command of a shape: its options by their long names, and its addresses.
struct Words<'word> {
    options: Vec<(&'static str, &'word str)>,
    addresses: Vec<&'word str>,
}

impl<'word> Words<'word> {
    /// The words taken apart; none when one is only known once the line runs, or an option is not among the known.
    fn of(words: &'word [Option<String>], known: &[&[Known]], takes_equals: bool) -> Option<Self> {
        let find = |is: &dyn Fn(&Known) -> bool| known.iter().copied().flatten().find(|option| is(option));
        let mut words = words.iter().map(Option::as_deref);
        let mut found = Self { options: Vec::new(), addresses: Vec::new() };

        while let Some(word) = words.next() {
            let word = word?;

            if let Some(long) = word.strip_prefix("--") {
                let (name, joined) = match long.split_once('=').filter(|_| takes_equals) {
                    Some((name, value)) => (name, Some(value)),
                    None => (long, None),
                };
                let &(_, name, takes_value) = find(&|option| option.1 == name)?;
                let value = match joined {
                    Some(value) if takes_value => value,
                    Some(_) => return None,
                    None if takes_value => words.next()??,
                    None => "",
                };

                found.options.push((name, value));
            } else if let Some(letters) = word.strip_prefix('-').filter(|letters| !letters.is_empty()) {
                let mut signs = letters.chars();

                while let Some(letter) = signs.next() {
                    let &(_, name, takes_value) = find(&|option| option.0 == Some(letter))?;

                    if !takes_value {
                        found.options.push((name, ""));
                        continue;
                    }

                    let rest = signs.as_str();
                    let value = if rest.is_empty() { words.next()?? } else { rest };

                    found.options.push((name, value));
                    break;
                }
            } else {
                found.addresses.push(word);
            }
        }

        Some(found)
    }

    fn has(&self, names: &[&str]) -> bool {
        self.options.iter().any(|(name, _)| names.contains(name))
    }

    /// Whether what it writes and reads by its options leaves the files of the project alone.
    fn keeps_files(&self) -> bool {
        self.options.iter().all(|&(name, value)| match name {
            "output" | "output-document" => DISCARDS.contains(&value),
            "write-out" => !value.contains("%output{") && keeps_read(name, value),
            "cookie" | "cookie-jar" => is_in_temporary(value),
            _ => keeps_read(name, value),
        })
    }
}

/// Whether a value that names a file to read names one in a temporary folder.
fn keeps_read(option: &str, value: &str) -> bool {
    let named = value
        .strip_prefix('@')
        .or_else(|| value.split_once("=@").map(|(_, path)| path))
        .or_else(|| value.split_once("=<").map(|(_, path)| path))
        .or_else(|| {
            value
                .split_once('@')
                .filter(|(name, _)| option == "data-urlencode" && !name.contains('='))
                .map(|(_, path)| path)
        });
    let Some(named) = named else {
        return true;
    };
    let (path, settings) = match option {
        "form" => named.split_once(';').unwrap_or((named, "")),
        _ => (named, ""),
    };

    !settings.contains(['@', '<']) && !(option == "form" && path.contains(',')) && is_in_temporary(path)
}

/// Whether the path is written out whole and lies in a temporary folder.
fn is_in_temporary(path: &str) -> bool {
    path.starts_with('/')
        && !path.contains('=')
        && !path.contains("://")
        && is_temporary_on(&from_folder(path, "/"), RunsOn::Container)
}

/// Whether it is a request without a body that makes no file: curl or wget with only the options of that shape.
pub fn is_discarding_request(program: &str, words: &[Option<String>]) -> bool {
    let (known, takes_equals): (&[&[Known]], bool) = match program {
        "curl" => (&[CURL_GET], false),
        "wget" => (&[WGET_GET], true),
        _ => return false,
    };
    let Some(words) = Words::of(words, known, takes_equals) else {
        return false;
    };
    let names_output = program == "curl" || words.has(&["output-document"]);

    names_output
        && words.keeps_files()
        && !words.addresses.is_empty()
        && words.addresses.iter().all(|address| {
            let is_web = address.starts_with("http://") || address.starts_with("https://");

            !address.contains(['{', '}']) && (is_web || is_own_authority(authority_of(address)))
        })
}

/// Whether it is one curl that sends a form to a program in its own container, with only the options of that shape.
pub fn is_own_form(program: &str, words: &[Option<String>]) -> bool {
    if program != "curl" {
        return false;
    }

    let Some(words) = Words::of(words, &[CURL_GET, CURL_FORM], false) else {
        return false;
    };
    let changes = words.has(&["data", "data-raw", "data-urlencode", "json", "form"])
        || words.options.iter().any(|(name, value)| *name == "request" && !is_safe(value));
    let [address] = words.addresses.as_slice() else {
        return false;
    };
    let Some(rest) = address.strip_prefix("http://").or_else(|| address.strip_prefix("https://")) else {
        return false;
    };
    let Some((authority, path)) = rest.split_once('/') else {
        return false;
    };

    changes && words.keeps_files() && is_own_authority(authority) && !path.contains(['{', '}', '[', ']', '\\'])
}

fn authority_of(address: &str) -> &str {
    address.split(['/', '?', '#']).next().unwrap_or_default()
}

/// Whether it is written as a host of its own container with a port.
fn is_own_authority(authority: &str) -> bool {
    authority.rsplit_once(':').is_some_and(|(host, port)| {
        OWN_HOSTS.contains(&host) && !port.is_empty() && port.bytes().all(|byte| byte.is_ascii_digit())
    })
}

fn is_safe(method: &str) -> bool {
    SAFE_METHODS.iter().any(|safe| safe.eq_ignore_ascii_case(method))
}

/// Whether the words ask for a change that no file they name shows: a changing method or a settings file of curl, or a
/// form or changing method of HTTPie. It reads from a pipe or a file when it is fed.
pub fn is_changing_request(program: &str, words: &[Option<String>], is_fed: bool) -> bool {
    match program {
        "curl" => curl_changes(words),
        "http" | "https" | "xh" | "xhs" => httpie_changes(words, is_fed),
        _ => false,
    }
}

fn curl_changes(words: &[Option<String>]) -> bool {
    let mut words = words.iter().map(Option::as_deref);

    while let Some(word) = words.next() {
        let Some(word) = word else { continue };
        let method = match word {
            "--request" => words.next(),
            "--config" => return true,
            _ if word.starts_with("--") => None,
            _ => {
                let Some(letters) = word.strip_prefix('-') else { continue };
                let mut signs = letters.chars();
                let Some(letter) = signs.find(|letter| CURL_WITH_VALUE.contains(*letter)) else { continue };
                let rest = signs.as_str();

                match letter {
                    'K' => return true,
                    'X' if rest.is_empty() => words.next(),
                    'X' => Some(Some(rest)),
                    _ => None,
                }
            }
        };

        if method.is_some_and(|method| !method.is_some_and(is_safe)) {
            return true;
        }
    }

    false
}

fn httpie_changes(words: &[Option<String>], is_fed: bool) -> bool {
    let mut words = words.iter().map(Option::as_deref);
    let mut operands = Vec::new();
    let (mut has_raw, mut ignores_input, mut default_scheme) = (false, false, false);

    while let Some(word) = words.next() {
        let Some(option) = word.and_then(|word| word.strip_prefix('-')).filter(|option| !option.is_empty()) else {
            operands.push(word);
            continue;
        };

        if let Some(long) = option.strip_prefix('-') {
            let name = long.split_once('=').map_or(long, |(name, _)| name);

            match name {
                "raw" => has_raw = true,
                "ignore-stdin" => ignores_input = true,
                "offline" => return false,
                "default-scheme" => default_scheme = true,
                _ => {}
            }

            if !long.contains('=') && HTTPIE_LONG_WITH_VALUE.contains(&long) {
                words.next();
            }
        } else {
            ignores_input |= option.starts_with('I');

            if option.len() == 1 && HTTPIE_SHORT_WITH_VALUE.contains(option) {
                words.next();
            }
        }
    }

    let is_method = |word: &str| !word.is_empty() && word.bytes().all(|byte| byte.is_ascii_alphabetic());

    match operands.as_slice() {
        [Some(method), _, ..] if is_method(method) => !is_safe(method),
        [_, items @ ..] => {
            default_scheme
                || has_raw
                || (is_fed && !ignores_input)
                || items.iter().any(|item| item.is_none_or(is_body_item))
        }
        [] => false,
    }
}

/// Whether the item goes in the body: neither a header nor a part of the query. One with a backslash counts.
fn is_body_item(item: &str) -> bool {
    if item.contains('\\') {
        return true;
    }

    let mut signs = item.chars();
    let Some(separator) = signs.find(|sign| matches!(sign, '=' | ':' | '@')) else {
        return false;
    };
    let rest = signs.as_str();

    match separator {
        '=' => !rest.starts_with('='),
        ':' => rest.starts_with('='),
        _ => true,
    }
}
