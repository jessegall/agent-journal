//! The place in which one report at a time is worked out.

#![allow(clippy::unwrap_used)]

use std::pin::pin;

use file_edits::place::{Place, REPORTS_MOST};
use futures_util::poll;

#[tokio::test]
async fn a_second_report_waits_until_the_first_is_done() {
    let place = Place::new();
    let first = place.take_turn().await.unwrap();
    let mut second = pin!(place.take_turn());

    assert!(poll!(&mut second).is_pending());

    drop(first);

    assert!(poll!(second).is_ready());
}

#[test]
fn a_full_room_refuses_the_next_report_at_once_until_one_leaves() {
    let place = Place::new();
    let mut seats: Vec<_> = (0..REPORTS_MOST).map(|_| place.take_seat().unwrap()).collect();

    assert!(place.take_seat().is_err());

    seats.pop();

    assert!(place.take_seat().is_ok());
}
