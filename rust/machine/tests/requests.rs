//! What the journal can ask, and what the machine takes.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;

use std::os::unix::fs::PermissionsExt as _;

use common::{MEETING, NOW, Signer, keeper, line, place, started_again, whole};
use journal_machine::{
    Allowed, Answer, Clock, Enrolling, Folder, Journal, Keeper, MachineKey, Owner, PAUSE_FILE, most_body_bytes,
};
use wire::{Digest, Docker, Enroll, Hello};

const HELLO: &str = "/hello?connection=1";

fn hello(keeper: &mut journal_machine::Keeper) -> Hello {
    hello_of(keeper, HELLO)
}

fn hello_of(keeper: &mut journal_machine::Keeper, target: &str) -> Hello {
    let (status, body) = whole(keeper.answer("GET", target, b"", NOW));

    assert_eq!(status, 200);
    Hello::read(&body).unwrap()
}

#[test]
fn every_path_that_is_not_one_of_the_connection_is_refused_without_a_word() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);
    let refused = [
        ("PUT", "/second"),
        ("GET", "/runs"),
        ("PUT", "/runs/1"),
        ("GET", "/runs/1/log?from=0"),
        ("POST", "/runs/1/stop"),
        ("DELETE", "/runs/1"),
        ("PUT", "/images/a"),
        ("PUT", "/layers/a"),
        ("GET", "/files/a"),
        ("PUT", "/files/a"),
        ("POST", "/yes"),
        ("GET", "/"),
        ("GET", "/enroll/"),
    ];

    for has_yes in [false, true] {
        if has_yes {
            assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW)).0, 204);
        }

        for (method, target) in refused {
            assert_eq!(whole(keeper.answer(method, target, b"", NOW)), (404, Vec::new()), "{method} {target}");
            assert_eq!(most_body_bytes(method, target), 0, "{method} {target}");
        }
    }
}

#[test]
fn it_says_who_it_is_only_before_the_yes_and_only_during_a_meeting() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);

    assert_eq!(whole(keeper.answer("GET", "/enroll", b"", NOW)).0, 404);

    keeper.enroll_with(Enrolling { code: "4k2m-9xq7".to_owned(), name: "Laptop".to_owned(), asked: None });

    let (status, body) = whole(keeper.answer("GET", "/enroll", b"", NOW));
    let enroll = Enroll::read(&body).unwrap();

    assert_eq!((status, enroll.code.as_str(), enroll.name.as_str()), (200, "4k2m-9xq7", "Laptop"));
    assert_eq!(enroll.limits(), Allowed::default().limits());

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    assert_eq!(whole(keeper.answer("GET", "/enroll", b"", NOW)).0, 404);
}

#[test]
fn an_unsigned_or_made_up_yes_is_refused_and_nothing_is_written() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);
    let right = signer.yes(&key.digest(), MEETING, NOW);
    let text = String::from_utf8(right.clone()).unwrap().lines().nth(1).unwrap().to_owned();
    let changed = String::from_utf8(right).unwrap().replace(MEETING, "01mb0000000000000000000008");
    let refused = [
        Vec::new(),
        text.clone().into_bytes(),
        format!("\n{text}\n").into_bytes(),
        Signer::new().yes(&key.digest(), MEETING, NOW),
        signer.yes(&Digest::of(b"another key"), MEETING, NOW),
        signer.yes(&key.digest(), "01mb0000000000000000000008", NOW),
        signer.sign("program", &text),
        signer.sign("yes", &text.replace('}', r#","rights":true}"#)),
        changed.into_bytes(),
    ];

    for body in refused {
        assert_eq!(whole(keeper.answer("PUT", "/yes", &body, NOW)), (403, Vec::new()));
    }

    assert!(!keeper.has_yes());
    assert!(hello(&mut keeper).meeting.is_none());
    assert_eq!(std::fs::read_dir(&path).unwrap().count(), 0);
}

#[test]
fn a_kept_yes_is_in_files_only_its_user_reads() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW)).0, 204);
    assert_eq!(hello(&mut keeper).meeting.unwrap().as_str(), MEETING);
    assert_eq!(std::fs::metadata(&path).unwrap().permissions().mode() & 0o777, 0o700);

    assert_eq!(std::fs::metadata(path.join("journal")).unwrap().permissions().mode() & 0o777, 0o700);

    for name in ["key", "journal.json", "allowed.json", "ledger.json", "highest.json"] {
        let mode = std::fs::metadata(path.join("journal").join(name)).unwrap().permissions().mode();

        assert_eq!(mode & 0o777, 0o600, "{name}");
    }
}

#[test]
fn a_yes_whose_answer_got_lost_is_taken_again_also_after_a_restart() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let yes = signer.yes(&key.digest(), MEETING, NOW);
    let mut first = keeper(&path, &signer, &key);

    // The yes that never arrived: the machine says that it has none, and the journal sends the same one.
    assert!(hello(&mut first).meeting.is_none());

    // The answer to it is lost, and the program starts again.
    drop(first.answer("PUT", "/yes", &yes, NOW));

    let mut again = started_again(&path);

    assert!(hello(&mut again).meeting.is_some());
    assert_eq!(whole(again.answer("PUT", "/yes", &yes, NOW + 3600)).0, 204);
}

#[test]
fn after_the_yes_another_machine_is_not_taken_for_this_one() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);
    let yes = signer.yes(&key.digest(), MEETING, NOW);
    let other = String::from_utf8(yes.clone()).unwrap();
    let text = other.lines().nth(1).unwrap().replace(common::MACHINE, "01mb0000000000000000000002");

    keeper.answer("PUT", "/yes", &yes, NOW);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.sign("yes", &text), NOW)).0, 403);
}

#[test]
fn with_a_wrong_clock_it_takes_no_yes() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);
    let ahead = signer.yes(&key.digest(), MEETING, NOW + 121);
    let near = signer.yes(&key.digest(), MEETING, NOW + 120);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &ahead, NOW)).0, 409);
    assert_eq!(whole(keeper.answer("PUT", "/yes", &near, 0)).0, 409);
    assert!(!keeper.has_yes());
    assert_eq!(whole(keeper.answer("PUT", "/yes", &near, NOW)).0, 204);

    // The clock went back past the newest signed time it saw.
    assert!(keeper.is_clock_wrong(NOW - 1));
    assert!(!keeper.is_clock_wrong(NOW));
}

#[test]
fn events_go_on_with_their_numbers_and_from_the_one_asked() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let first = line(keeper.answer("GET", "/events?from=1", b"", NOW));

    assert_eq!((first["number"].as_u64(), first["type"].as_str()), (Some(1), Some("room")));
    assert_eq!(first["free_memory_bytes"].as_u64(), Some(0), "nothing is measured, so nothing counts as free");
    assert_eq!(line(keeper.answer("GET", "/events?from=0", b"", NOW))["number"], 2);
    assert_eq!(line(keeper.answer("GET", "/events?from=3", b"", NOW))["number"], 3);
    assert_eq!(line(started_again(&path).answer("GET", "/events?from=1", b"", NOW))["number"], 4);
}

#[test]
fn a_change_of_what_is_allowed_or_of_docker_is_an_event() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let Answer::Lines(mut lines) = keeper.answer("GET", "/events?from=1", b"", NOW) else { panic!("no lines") };

    lines.borrow_and_update();
    keeper.see_docker(Docker::Missing, NOW);
    assert!(!lines.has_changed().unwrap(), "nothing changed");

    keeper.see_docker(Docker::On, NOW);
    assert!(lines.has_changed().unwrap());
    lines.borrow_and_update();

    keeper.allow(Allowed { places: 1, ..Allowed::default() }, NOW);

    let room: serde_json::Value = serde_json::from_slice(&lines.borrow_and_update()).unwrap();

    assert_eq!((room["places"].as_u64(), room["docker"].as_str()), (Some(1), Some("on")));
}

#[test]
fn a_yes_that_is_kept_already_writes_nothing() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);
    let yes = signer.yes(&key.digest(), MEETING, NOW);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &yes, NOW)).0, 204);

    let served = Folder::open(path).unwrap().served();
    let lowered = Allowed { places: 1, ..Allowed::default() };

    served.write_json(Allowed::FILE, &lowered).unwrap();
    assert_eq!(whole(keeper.answer("PUT", "/yes", &yes, NOW)).0, 204);
    assert_eq!(served.read_json::<Allowed>(Allowed::FILE).unwrap(), Some(lowered));
}

#[test]
fn a_new_yes_that_cannot_be_written_whole_leaves_the_journal_served_before() {
    let signer = Signer::new();
    let (old_key, new_key) = (MachineKey::make().unwrap(), MachineKey::make().unwrap());
    let path = place();
    let mut left = keeper(&path, &signer, &old_key);

    left.answer("PUT", "/yes", &signer.yes(&old_key.digest(), MEETING, NOW), NOW);

    let mut met = keeper(&path, &signer, &new_key);
    let yes = signer.yes(&new_key.digest(), MEETING, NOW);

    // A directory stands where the link to the new folder is made, so the last step fails.
    std::fs::create_dir(path.join("journal.next")).unwrap();
    assert_eq!(whole(met.answer("PUT", "/yes", &yes, NOW)).0, 500);

    let folder = Folder::open(path.clone()).unwrap().served();

    assert_eq!(MachineKey::read(&folder).unwrap().unwrap().digest(), old_key.digest());
    assert!(started_again(&path).has_yes());
}

#[test]
fn a_kept_yes_that_is_not_the_one_of_the_key_stops_the_start() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();

    keeper(&path, &signer, &key).answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let folder = Folder::open(path).unwrap();
    let kept: Journal = folder.served().read_json(Journal::FILE).unwrap().unwrap();
    let other = MachineKey::make().unwrap();

    assert!(Keeper::new(folder, kept, other, Allowed::default(), Clock { built_at: 1 }, 7).is_err());
}

#[test]
fn events_are_answered_only_after_the_yes_and_never_from_far_ahead() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);

    assert_eq!(whole(keeper.answer("GET", "/events?from=1", b"", NOW)), (404, Vec::new()));

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let far = format!("/events?from={}", u64::MAX);

    assert_eq!(whole(keeper.answer("GET", &far, b"", NOW)).0, 400);
    assert_eq!(whole(keeper.answer("GET", "/events?from=2", b"", NOW)).0, 400);
    assert_eq!(line(keeper.answer("GET", "/events?from=1", b"", NOW))["number"], 1);
}

#[test]
fn protocol_2_says_the_two_answers_and_takes_a_yes_without_its_owner_as_none() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let first = hello(&mut keeper);
    let asked = hello_of(&mut keeper, "/hello?connection=1&protocol=2");

    assert_eq!((first.attended, first.by_itself, first.meeting.is_some()), (None, None, true));
    assert_eq!((asked.attended, asked.by_itself, asked.meeting), (Some(true), Some(false), None));

    let owned = signer.owned_yes(&key.digest(), MEETING, NOW);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &owned, NOW)).0, 204);
    assert!(hello_of(&mut keeper, "/hello?connection=1&protocol=2").meeting.is_some());
}

#[test]
fn a_yes_that_takes_the_place_of_one_without_its_owner_keeps_the_pause() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);
    Folder::open(path.clone()).unwrap().served().write_json(PAUSE_FILE, &(NOW + 60)).unwrap();
    keeper.reread_pause(NOW);

    let owned = signer.owned_yes(&key.digest(), MEETING, NOW);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &owned, NOW)).0, 204);

    let mut again = started_again(&path);

    assert_eq!(hello(&mut again).places, 0);
    assert!(hello_of(&mut again, "/hello?connection=1&protocol=2").meeting.is_some());
}

#[test]
fn a_yes_that_names_another_user_than_the_line_is_refused_also_after_a_restart() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);
    let owned = signer.owned_yes(&key.digest(), MEETING, NOW);

    keeper.expect_owner(Owner::of("01mb0000000000000000000002".to_owned(), "Ada"));

    assert_eq!(whole(keeper.answer("PUT", "/yes", &owned, NOW)).0, 403);
    assert!(!keeper.has_yes());

    // A yes of protocol 1 names nobody, so the line has nothing to hold it to.
    assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW)).0, 204);

    let mut again = started_again(&path);

    assert_eq!(whole(again.answer("PUT", "/yes", &owned, NOW)).0, 403);
}

#[test]
fn a_personal_machine_offers_two_places_and_a_paused_one_none() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let path = place();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);
    keeper.allow(Allowed { places: 3, ..Allowed::default() }, NOW);

    assert_eq!(hello(&mut keeper).places, 2);

    keeper.allow(Allowed { places: 3, attended: false, ..Allowed::default() }, NOW);

    assert_eq!(hello(&mut keeper).places, 3);

    let served = Folder::open(path).unwrap().served();

    served.write_json(PAUSE_FILE, &(NOW + 60)).unwrap();
    keeper.reread_pause(NOW);

    assert_eq!(hello(&mut keeper).places, 0);
}
