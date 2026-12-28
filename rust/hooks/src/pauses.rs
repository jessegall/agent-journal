//! Whether a line waits longer than it may, the same as PHP says (Domain\Core\Agents\Support\ShellLineRefusal).

use crate::run_text::{places_of, starts_command};

/// The seconds a line may pause, such as for a page to draw.
const PAUSE_SECONDS: f64 = 5.0;

/// The words that open a loop.
const LOOPS: [&str; 3] = ["while", "until", "for"];

/// The words of a loop or a branch after which a command starts.
const OPENERS: [&str; 3] = ["do", "then", "else"];

/// Whether the line pauses in a loop, or for longer than a line may in all.
pub fn waits_too_long(run_text: &str) -> bool {
    pauses_in_loop(run_text) || paused_seconds_in(run_text) > PAUSE_SECONDS
}

/// Whether a loop of the line sleeps between its rounds.
fn pauses_in_loop(text: &str) -> bool {
    LOOPS
        .iter()
        .flat_map(|word| places_of(text, word))
        .filter(|(before, after)| starts_command(before, &[]) && follows_space(after))
        .any(|(_, round)| {
            places_of(round, "do")
                .any(|(before, body)| opens_round(before) && follows_space(body) && sleeps_before_done(body))
        })
}

/// Whether a `do` after this text opens the round of a loop.
fn opens_round(before: &str) -> bool {
    let read = before.trim_end();

    read.ends_with(';') || before.split_at(read.len()).1.contains('\n')
}

/// Whether the round sleeps before it ends.
fn sleeps_before_done(body: &str) -> bool {
    places_of(body, "sleep")
        .find(|(_, after)| follows_space(after))
        .is_some_and(|(before, _)| places_of(before, "done").next().is_none())
}

/// How long the line sleeps in all.
fn paused_seconds_in(text: &str) -> f64 {
    places_of(text, "sleep")
        .filter(|(before, after)| starts_command(before, &OPENERS) && follows_space(after))
        .filter_map(|(_, after)| seconds_of(after.trim_start()))
        .sum()
}

/// The seconds of a pause such as `0.5` or `2m`; none when it is known only once the line runs.
fn seconds_of(pause: &str) -> Option<f64> {
    let is_number = |sign: char| sign.is_ascii_digit() || sign == '.';
    let (number, unit) = pause.split_at(pause.find(|sign| !is_number(sign)).unwrap_or(pause.len()));
    let factor = match unit.chars().next() {
        Some('m') => 60.0,
        Some('h') => 3_600.0,
        Some('d') => 86_400.0,
        _ => 1.0,
    };

    number.trim_end_matches('.').parse::<f64>().ok().map(|count| count * factor)
}

fn follows_space(text: &str) -> bool {
    text.starts_with(|sign: char| sign.is_ascii_whitespace())
}
