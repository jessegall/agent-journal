//! Who is let in, and that PHP hears nothing of anybody else.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;

use std::sync::atomic::Ordering;
use std::time::Duration;

use common::{Connected, Key, MACHINE, OTHER_MACHINE, Served, Trial, program_side, read, state, with_another_secret};
use connections::{Answered, Away, Secrets, configure};
use laravel::testing::MakesHttpRequests as _;
use tokio::io::{AsyncReadExt as _, AsyncWriteExt as _};
use tokio::time::Instant;

/// Waits until the service gave the connection up, and says that the machine was never asked anything.
async fn is_refused(connected: Connected) -> bool {
    connected.serving.await.unwrap();

    !connected.machine.0.is_proven.load(Ordering::SeqCst)
}

#[tokio::test(start_paused = true)]
async fn every_door_is_closed_until_php_told_and_while_there_is_no_machine_and_no_line() {
    let trial = Trial::new();

    assert!(trial.service.admit(&["network"], "journal.local", &[]).is_none());

    trial.tell(1, &[], false);

    assert!(trial.service.admit(&["network"], "journal.local", &[]).is_none());
    assert!(trial.service.admit(&["front"], "journal.example", &[]).is_none());
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_door_opens_only_when_php_opened_it_and_the_header_names_it_once() {
    let trial = Trial::new();
    let mut told = state(1, &trial.journal, &[(MACHINE, &Key::new())], false);

    told["doors"] = serde_json::json!({ "front": null, "network": false });
    assert!(trial.hub.take(read(told.clone())));

    assert!(trial.service.admit(&["network"], "journal.local", &[]).is_none());
    assert!(trial.service.admit(&["front"], "journal.example", &[]).is_none());

    told["doors"] = serde_json::json!({ "front": "journal.example", "network": false });
    assert!(trial.hub.take(read(told)));

    assert!(trial.service.admit(&["front"], "journal.example:443", &[]).is_some());
    assert!(trial.service.admit(&["front"], "evil.example", &[]).is_none());
    assert!(trial.service.admit(&["front", "front"], "journal.example", &[]).is_none());
    assert!(trial.service.admit(&["network"], "journal.example", &[]).is_none());
    assert!(trial.service.admit(&["tunnel"], "journal.example", &[]).is_none());
    assert!(trial.service.admit(&[], "journal.example", &[]).is_none());

    let mut told = state(2, &trial.journal, &[(MACHINE, &Key::new())], false);
    told["doors"]["front"] = "journal.example:443".into();
    assert!(trial.hub.take(read(told)));
    assert!(trial.service.admit(&["front"], "journal.example:443", &[]).is_some());

    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_private_address_at_the_https_address_is_unknown() {
    let trial = Trial::new();

    trial.tell(1, &[(MACHINE, &Key::new())], false);

    let caller = |door: &str, host: &str, address: &str| {
        trial.service.admit(&[door], host, &[address]).unwrap().0.caller.to_string()
    };

    assert_eq!(caller("front", "journal.example", "203.0.113.7"), "203.0.113.7");
    assert_eq!(caller("front", "journal.example", "172.18.0.1"), "unknown");
    assert_eq!(caller("front", "journal.example", "::ffff:10.0.0.1"), "unknown");
    assert_eq!(caller("front", "journal.example", "100.64.0.5"), "unknown");
    assert_eq!(caller("front", "journal.example", "100.127.255.255"), "unknown");
    assert_eq!(caller("front", "journal.example", "100.128.0.1"), "100.128.0.1");
    assert_eq!(caller("network", "journal.local", "192.168.1.9"), "192.168.1.9");
    assert_eq!(caller("network", "journal.local", "not an address"), "unknown");
}

#[tokio::test(start_paused = true)]
async fn a_stranger_and_a_wrong_key_are_refused_without_a_request_to_php() {
    let trial = Trial::new();

    trial.tell(1, &[(MACHINE, &Key::new())], false);

    assert!(is_refused(trial.connect(&Key::new())).await);
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_known_key_is_asked_hello_and_its_events_and_each_is_stored_before_the_next_is_read() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let mut machine = trial.connect(&key);

    assert_eq!(machine.asked.recv().await.unwrap(), "hello");
    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");
    assert_eq!(machine.asked.recv().await.unwrap(), "events from 5");

    let room =
        r#"{"number":5,"at":1,"type":"room","places":1,"free_memory_bytes":1,"free_disk_bytes":1,"docker":"on"}"#;

    machine.events.send(room.to_owned()).unwrap();

    let report = trial.reports.recv().await.unwrap();

    assert_eq!(report["type"], "event");
    assert_eq!(report["revision"], 1);
    assert_eq!(report["machine"], MACHINE);
    assert_eq!(report["event"]["number"], 5);
}

#[tokio::test(start_paused = true)]
async fn a_removed_key_loses_its_connection_and_is_refused_after_that() {
    let mut trial = Trial::new();
    let key = Key::new();
    let other = Key::new();

    trial.tell(1, &[(MACHINE, &key), (OTHER_MACHINE, &other)], false);

    let machine = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");

    trial.tell(2, &[(OTHER_MACHINE, &other)], false);
    machine.serving.await.unwrap();
    machine.closed.await.unwrap();

    let before = trial.requests();

    assert!(is_refused(trial.connect(&key)).await);
    assert_eq!(trial.requests(), before);
}

#[tokio::test(start_paused = true)]
async fn a_door_that_closes_takes_its_connections_with_it() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let machine = trial.connect(&key);

    trial.reports.recv().await.unwrap();

    let mut told = state(2, &trial.journal, &[(MACHINE, &key)], false);

    told["doors"]["network"] = serde_json::json!(false);
    assert!(trial.hub.take(read(told)));

    machine.serving.await.unwrap();
}

#[tokio::test(start_paused = true)]
async fn a_second_connection_with_another_key_is_refused_without_a_request_to_php() {
    let mut trial = Trial::new();
    let key = Key::new();
    let other = Key::new();

    trial.tell(1, &[(MACHINE, &key), (OTHER_MACHINE, &other)], false);

    let mut machine = trial.connect(&key);

    assert_eq!(machine.asked.recv().await.unwrap(), "hello");
    trial.reports.recv().await.unwrap();

    let before = trial.requests();
    let first = machine.machine.0.number.load(Ordering::SeqCst);

    trial.connect_as(&other, first).serving.await.unwrap();

    assert_eq!(trial.requests(), before);

    let second = trial.connect_as(&key, first);

    assert!(tokio::time::timeout(Duration::from_secs(120), second.serving).await.is_err());
    assert_eq!(trial.requests(), before);
}

#[tokio::test(start_paused = true)]
async fn the_same_key_twice_is_refused_while_the_first_answers_and_taken_once_it_does_not() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let first = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");

    trial.connect(&key).serving.await.unwrap();

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "twice");
    assert!(!first.serving.is_finished());

    first.machine.0.is_silent.store(true, Ordering::SeqCst);

    let started = Instant::now();
    let third = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");
    assert_eq!(started.elapsed().as_secs(), 5);
    first.serving.await.unwrap();
    assert!(!third.serving.is_finished());
}

#[tokio::test(start_paused = true)]
async fn a_stranger_with_a_wrong_code_is_asked_one_thing_and_php_hears_nothing() {
    let trial = Trial::new();

    trial.tell(1, &[], true);

    let mut machine = trial.connect(&Key::new());

    "another-code".clone_into(&mut machine.machine.0.code.lock().unwrap());

    machine.serving.await.unwrap();

    assert_eq!(machine.asked.recv().await.unwrap(), "enroll");
    assert!(machine.asked.try_recv().is_err());
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_stranger_with_an_open_code_gets_nothing_until_a_state_names_its_key() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[], true);

    let mut machine = trial.connect(&key);
    let report = trial.reports.recv().await.unwrap();

    assert_eq!(report["type"], "enrolled");
    assert_eq!(report["meeting"], common::MEETING);
    assert_eq!(report["key"], key.digest().as_str());
    assert!(report.get("code").is_none());
    assert_eq!(machine.asked.recv().await.unwrap(), "enroll");
    assert!(machine.asked.try_recv().is_err());
    assert!(trial.hub.take(read(state(2, &trial.journal, &[(MACHINE, &key)], false))));
    assert_eq!(machine.asked.recv().await.unwrap(), "hello");
    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");
}

#[tokio::test(start_paused = true)]
async fn a_machine_that_stays_away_for_a_minute_is_gone() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let machine = trial.connect(&key);

    trial.reports.recv().await.unwrap();
    machine.machine.0.is_silent.store(true, Ordering::SeqCst);

    let started = Instant::now();

    machine.serving.await.unwrap();
    assert_eq!(started.elapsed().as_secs(), 60);
    assert_eq!(trial.reports.recv().await.unwrap()["type"], "gone");
    assert_eq!(started.elapsed().as_secs(), 120);
}

#[tokio::test(start_paused = true)]
async fn a_machine_that_came_back_has_a_whole_minute_from_when_it_left_again() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let first = trial.connect(&key);

    trial.reports.recv().await.unwrap();
    first.closed.abort();
    first.machine.0.is_silent.store(true, Ordering::SeqCst);
    first.serving.await.unwrap();
    tokio::time::sleep(Duration::from_secs(30)).await;

    let second = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");
    second.machine.0.is_silent.store(true, Ordering::SeqCst);
    second.serving.await.unwrap();

    let left = Instant::now();

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "gone");
    assert_eq!(left.elapsed().as_secs(), 60);
}

#[tokio::test(start_paused = true)]
async fn a_yes_that_follows_the_state_at_once_reaches_the_machine() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[], true);

    let mut machine = trial.connect(&key);

    trial.reports.recv().await.unwrap();
    assert_eq!(machine.asked.recv().await.unwrap(), "enroll");

    let folder = std::env::temp_dir().join("connections-yes-test");

    std::fs::create_dir_all(&folder).unwrap();
    std::fs::write(folder.join("to-service"), "secret").unwrap();

    let app = configure(trial.hub.clone(), Secrets::in_folder(folder)).for_testing(env!("CARGO_MANIFEST_DIR")).create();

    assert!(trial.hub.take(read(state(2, &trial.journal, &[(MACHINE, &key)], false))));

    app.put(format!("/machines/{MACHINE}/yes"))
        .header("authorization", "Bearer secret")
        .json(serde_json::json!("signed"))
        .await
        .assert_status(200);
}

#[tokio::test(start_paused = true)]
async fn the_journals_key_as_openssl_exports_it_is_read() {
    let trial = Trial::new();
    let mut told = state(1, &trial.journal, &[], false);

    told["journal_key"] = Key::exported_by_openssl().into();

    assert!(trial.hub.take(read(told)));
    assert!(trial.hub.is_ready());
}

#[tokio::test(start_paused = true)]
async fn at_start_it_waits_for_php_with_every_door_closed_and_then_says_each_minute_that_it_is_there() {
    let mut trial = Trial::new();
    let running = tokio::spawn(trial.service.clone().run());

    tokio::time::sleep(Duration::from_secs(10)).await;

    assert!(!trial.hub.is_ready());
    *trial.php.state.lock().unwrap() = Some(state(1, &trial.journal, &[(MACHINE, &Key::new())], false));

    let started = Instant::now();

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "alive");
    assert_eq!(trial.reports.recv().await.unwrap()["type"], "alive");
    assert!(started.elapsed() <= Duration::from_secs(150));
    assert!(trial.hub.is_ready());
    running.abort();
}

#[tokio::test(start_paused = true)]
async fn a_connection_has_five_seconds_and_sixteen_kilobytes_for_its_proof() {
    let trial = Trial::new();

    trial.tell(1, &[(MACHINE, &Key::new())], false);

    let started = Instant::now();
    let silent = trial.connect_raw();

    silent.1.await.unwrap();
    assert_eq!(started.elapsed().as_secs(), 5);

    let (mut near, serving) = trial.connect_raw();
    let started = Instant::now();
    // The start of a record of a handshake that never ends.
    let mut hello = vec![0x16, 0x03, 0x01, 0x40, 0x00, 0x01, 0x00, 0xff, 0xff];

    hello.resize(17 * 1024, 0);
    near.write_all(&hello).await.ok();
    serving.await.unwrap();
    assert_eq!(started.elapsed().as_secs(), 0);
    near.read_to_end(&mut Vec::new()).await.ok();
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_program_refuses_a_journal_with_another_key_and_no_request_is_made() {
    let trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let (near, serving) = trial.connect_raw();

    program_side(near, key, Key::new().digest()).await;
    serving.await.unwrap();
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn one_address_holds_ten_places_of_the_hundred_without_a_proof() {
    let trial = Trial::new();

    trial.tell(1, &[(MACHINE, &Key::new())], false);

    let enter = |caller: &str| trial.service.admit(&["network"], "journal.local", &[caller]);
    let silent: Vec<_> = (0..25).filter_map(|_| enter("203.0.113.66")).collect();

    assert_eq!(silent.len(), 10);
    assert!(enter("192.168.1.9").is_some());

    let others: Vec<_> = (0..9)
        .flat_map(|host| (0..10).map(move |_| format!("192.168.2.{host}")))
        .filter_map(|caller| enter(&caller))
        .collect();

    assert_eq!(others.len(), 90);
    assert!(enter("192.168.1.11").is_none());
    drop(silent);
    assert!(enter("192.168.1.11").is_some());
}

#[tokio::test(start_paused = true)]
async fn one_connection_waits_for_a_line_and_takes_no_place_at_the_door() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &Key::new())], true);

    let waiting = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "enrolled");

    for _ in 0..20 {
        trial.connect(&key).serving.await.unwrap();
    }

    let enter = || trial.service.admit(&["network"], "journal.local", &["192.168.1.9"]);
    let places: Vec<_> = (0..10).filter_map(|_| enter()).collect();

    assert_eq!(places.len(), 10);
    assert_eq!(trial.requests(), 1);
    assert!(!waiting.serving.is_finished());
}

#[tokio::test(start_paused = true)]
async fn the_first_other_key_at_a_line_is_told_of_once_and_does_not_wait() {
    let mut trial = Trial::new();

    trial.tell(1, &[(MACHINE, &Key::new())], true);

    let waiting = trial.connect(&Key::new());

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "enrolled");

    let other = Key::new();

    trial.connect(&other).serving.await.unwrap();

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "enrolled");

    trial.connect(&other).serving.await.unwrap();
    trial.connect(&Key::new()).serving.await.unwrap();

    assert!(trial.reports.try_recv().is_err());
    assert!(!waiting.serving.is_finished());
}

#[tokio::test(start_paused = true)]
async fn a_line_that_is_taken_back_closes_its_connection_while_another_waits() {
    let mut trial = Trial::new();
    let mut told = state(1, &trial.journal, &[], true);

    assert!(trial.hub.take(read(told.clone())));

    let waiting = trial.connect(&Key::new());

    trial.reports.recv().await.unwrap();
    told["revision"] = 2.into();
    told["lines"][0]["meeting"] = "01mb0000000000000000000008".into();
    assert!(trial.hub.take(read(told)));

    let started = Instant::now();

    waiting.serving.await.unwrap();
    assert_eq!(started.elapsed().as_secs(), 0);
}

/// A connection that proved its key, and whose requests are never opened.
fn unopened(trial: &Trial, key: &Key) -> tokio::task::JoinHandle<()> {
    let (arrival, pass) = trial.service.admit(&["network"], "journal.local", &["192.168.1.9"]).unwrap();
    let (near, far) = tokio::io::duplex(64 * 1024);
    let speak = |proven| async move {
        std::future::pending::<()>().await;
        drop(proven);
        None::<Served>
    };

    tokio::spawn(program_side(near, key.clone(), trial.journal.digest()));
    tokio::spawn(trial.service.clone().meet(far, arrival, pass, speak))
}

#[tokio::test(start_paused = true)]
async fn the_proof_and_the_opening_of_the_requests_have_five_seconds_together() {
    let trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let started = Instant::now();

    unopened(&trial, &key).await.unwrap();
    assert_eq!(started.elapsed().as_secs(), 5);
}

#[tokio::test(start_paused = true)]
async fn a_machine_removed_while_its_requests_are_opened_is_closed_at_once() {
    let trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let serving = unopened(&trial, &key);

    tokio::time::sleep(Duration::from_secs(1)).await;
    trial.tell(2, &[(OTHER_MACHINE, &Key::new())], false);

    let removed = Instant::now();

    serving.await.unwrap();
    assert_eq!(removed.elapsed().as_secs(), 0);
}

fn room(number: u64) -> String {
    format!(
        r#"{{"number":{number},"at":1,"type":"room","places":1,"free_memory_bytes":1,"free_disk_bytes":1,"docker":"on"}}"#
    )
}

#[tokio::test(start_paused = true)]
async fn an_event_is_told_once_and_a_room_every_five_seconds_at_most() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let machine = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");

    for number in [4, 5, 5, 5, 3, 6] {
        machine.events.send(room(number)).unwrap();
    }

    assert_eq!(trial.reports.recv().await.unwrap()["event"]["number"], 5);

    let first = Instant::now();

    assert_eq!(trial.reports.recv().await.unwrap()["event"]["number"], 6);
    assert_eq!(first.elapsed().as_secs(), 5);
}

#[tokio::test(start_paused = true)]
async fn php_hears_of_an_arrival_three_times_a_minute_at_most() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let _first = trial.connect(&key);

    assert_eq!(trial.reports.recv().await.unwrap()["type"], "connected");

    let started = Instant::now();

    for _ in 0..30 {
        trial.connect(&key).serving.await.unwrap();
        tokio::time::sleep(Duration::from_millis(100)).await;
    }

    let mut twice = 0;

    while trial.reports.try_recv().is_ok() {
        twice += 1;
    }

    assert_eq!(twice, 2);
    assert_eq!(trial.reports.recv().await.unwrap()["type"], "twice");
    assert!(started.elapsed() >= Duration::from_secs(59));
}

#[tokio::test(start_paused = true)]
async fn a_known_and_an_unknown_key_with_a_wrong_secret_half_are_answered_alike() {
    let trial = Trial::new();
    let known = Key::new();

    trial.tell(1, &[(MACHINE, &known)], false);

    let mut answers = Vec::new();

    for shown in [&known, &Key::new()] {
        let (near, serving) = trial.connect_raw();

        answers.push(with_another_secret(near, shown, &Key::new(), trial.journal.digest()).await);
        serving.await.unwrap();
    }

    assert_eq!(answers[0], answers[1]);
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn a_machine_that_never_says_who_it_is_gives_its_place_back_after_five_seconds() {
    let trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let started = Instant::now();
    let machine = trial.connect(&key);

    machine.machine.0.is_mute.store(true, Ordering::SeqCst);
    tokio::time::timeout(Duration::from_secs(30), machine.serving).await.expect("the connection was kept").unwrap();

    assert_eq!(started.elapsed().as_secs(), 5);
    assert_eq!(trial.requests(), 0);
}

#[tokio::test(start_paused = true)]
async fn only_one_connection_of_a_key_at_a_time_is_asked_who_it_is() {
    let trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);

    let mut first = trial.connect(&key);

    first.machine.0.is_mute.store(true, Ordering::SeqCst);
    assert_eq!(first.asked.recv().await.unwrap(), "hello");

    let started = Instant::now();
    let mut second = trial.connect(&key);

    tokio::time::timeout(Duration::from_secs(30), &mut second.serving).await.expect("the second one was kept").unwrap();

    assert_eq!(started.elapsed().as_secs(), 0);
    assert!(second.asked.try_recv().is_err());
}

#[tokio::test(start_paused = true)]
async fn the_events_of_a_machine_are_asked_only_once_php_stored_what_it_said_of_itself() {
    let mut trial = Trial::new();
    let key = Key::new();

    trial.tell(1, &[(MACHINE, &key)], false);
    *trial.php.answer.lock().unwrap() = Err(Away);

    let mut machine = trial.connect(&key);
    let connected = trial.reports.recv().await.unwrap();

    assert_eq!(connected["type"], "connected");
    assert!(connected["heard_at"].as_u64().is_some());
    assert_eq!(machine.asked.recv().await.unwrap(), "hello");
    tokio::time::sleep(Duration::from_secs(10)).await;
    assert!(machine.asked.try_recv().is_err());

    *trial.php.answer.lock().unwrap() = Ok(Answered::Stored { revision: 1 });

    assert_eq!(machine.asked.recv().await.unwrap(), "events from 5");
}
