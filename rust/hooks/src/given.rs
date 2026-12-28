//! The texts an agent already got.
//!
//! A text stands on the card of an agent until PHP handled the tool that brought it. Until then every tool is answered
//! from that card or from the one after it, so what a run got is kept here and it reads each text once. What is too long
//! to go along with one tool waits for the next one.

use std::collections::{HashMap, HashSet};
use std::sync::{LazyLock, Mutex, PoisonError};

use crate::card::{Decision, Response};

/// Of how many runs is remembered what they got, before all is let go: the runs of a day are far fewer.
const MOST_RUNS: usize = 4_096;

/// The most characters of all texts with one tool, below the ten thousand Claude Code passes on. `HookRoom` keeps to
/// the same number.
const ROOM: usize = 8_000;

/// The texts a run got, by their key. Two of one key can stand on a card at the same time.
type GivenTexts = HashMap<String, HashSet<String>>;

/// The texts each run got that still stand on its card, by its id.
static GIVEN: LazyLock<Mutex<HashMap<String, GivenTexts>>> = LazyLock::new(Mutex::default);

/// The response with the first texts that fit, of those the run did not get yet. The first one always goes along, and
/// those after it wait for the next tool. A refusal brings none, as the agent sees only why its tool is refused.
pub fn without_given(run_id: &str, response: Response) -> Response {
    if response.decision >= Decision::Deny {
        return Response { text_keys: Vec::new(), lines: Vec::new(), ..response };
    }

    if response.text_keys.len() != response.lines.len() {
        return response;
    }

    let mut runs = GIVEN.lock().unwrap_or_else(PoisonError::into_inner);

    if runs.len() >= MOST_RUNS {
        runs.clear();
    }

    let given = runs.entry(run_id.to_owned()).or_default();

    // One that left the card was handled, so its key may bring another text later.
    given.retain(|key, _| response.text_keys.contains(key));

    let mut length = 0;
    let mut text_keys = Vec::new();
    let mut lines = Vec::new();

    for (key, line) in response.text_keys.into_iter().zip(response.lines) {
        if given.get(&key).is_some_and(|texts| texts.contains(&line)) {
            continue;
        }

        length += line.chars().count();

        if !lines.is_empty() && length > ROOM {
            break;
        }

        given.entry(key.clone()).or_default().insert(line.clone());
        text_keys.push(key);
        lines.push(line);
    }

    Response { text_keys, lines, ..response }
}

/// Forgets that the run got the texts of the response, for a hook that was sent again and gets its earlier reply.
pub fn take_back(run_id: &str, response: &Response) {
    let mut runs = GIVEN.lock().unwrap_or_else(PoisonError::into_inner);

    let Some(given) = runs.get_mut(run_id) else {
        return;
    };

    for (key, line) in response.text_keys.iter().zip(&response.lines) {
        if let Some(texts) = given.get_mut(key) {
            texts.remove(line);
        }
    }
}
