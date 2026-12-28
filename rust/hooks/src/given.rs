//! The texts an agent already got from the card it has now.
//!
//! Tools an agent uses at the same moment are all answered from one card. The first of them brings its texts, so the
//! agent does not read them once per tool. What is too long to go along with one tool waits for the next one.

use std::collections::{HashMap, HashSet};
use std::sync::{LazyLock, Mutex, PoisonError};

use crate::card::Response;

/// Of how many runs is remembered what they got, before all is let go: the runs of a day are far fewer.
const MOST_RUNS: usize = 4_096;

/// The most characters of all texts with one tool, below the ten thousand Claude Code passes on. `HookRoom` keeps to
/// the same number.
const ROOM: usize = 8_000;

/// What each run got, by its id.
static GIVEN: LazyLock<Mutex<HashMap<String, Given>>> = LazyLock::new(Mutex::default);

/// What a run got from one card.
#[derive(Default)]
struct Given {
    card: String,
    keys: HashSet<String>,
}

/// The response with the first texts that fit, of those the run did not get yet from the card, which is known by its
/// digest. The first one always goes along, and those after it wait for the next tool.
pub fn without_given(run_id: &str, card: &str, response: Response) -> Response {
    if response.text_keys.len() != response.lines.len() {
        return response;
    }

    let mut runs = GIVEN.lock().unwrap_or_else(PoisonError::into_inner);

    if runs.len() >= MOST_RUNS {
        runs.clear();
    }

    let given = runs.entry(run_id.to_owned()).or_default();

    if given.card != card {
        *given = Given { card: card.to_owned(), keys: HashSet::new() };
    }

    let mut length = 0;
    let mut text_keys = Vec::new();
    let mut lines = Vec::new();

    for (key, line) in response.text_keys.into_iter().zip(response.lines) {
        if given.keys.contains(&key) {
            continue;
        }

        length += line.chars().count();

        if !lines.is_empty() && length > ROOM {
            break;
        }

        given.keys.insert(key.clone());
        text_keys.push(key);
        lines.push(line);
    }

    Response { text_keys, lines, ..response }
}
