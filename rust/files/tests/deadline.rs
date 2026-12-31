//! A disk that never answers.

#![allow(clippy::unwrap_used)]

use std::io::ErrorKind;
use std::sync::mpsc::channel;
use std::time::Duration;

use files::within;

#[test]
fn work_that_answers_gives_its_answer() {
    assert_eq!(within(Duration::from_secs(30), || 7).unwrap(), 7);
}

#[test]
fn work_that_never_answers_holds_nobody() {
    let (_open, never) = channel::<()>();
    let stuck = within(Duration::from_millis(20), move || never.recv().is_ok());

    assert_eq!(stuck.unwrap_err().kind(), ErrorKind::TimedOut);
}
