//! The requests of the connection and what they hold: nothing more than asked for, and nothing over its limit.

use wire::{Enroll, Event, Hello, MOST_ENROLL_BYTES, Refusal, Release, Request, Version, Word};

const ENROLL: &str = r#"{"protocol":1,"code":"4k2m-9xq7","name":"Laptop","places":3,"memory_bytes":4,"disk_bytes":5}"#;

const HELLO: &str = concat!(
    r#"{"protocol":1,"version":"1.0.0","running_since":1,"system":"mac-arm","docker":"on","clock":2,"#,
    r#""highest_order":0,"meeting":"","places":3,"memory_bytes":4,"disk_bytes":5,"update_refused":"","first":0}"#,
);

const ROOM: &str = concat!(
    r#"{"number":7,"at":1798531200,"type":"room","places":3,"free_memory_bytes":9126805504,"#,
    r#""free_disk_bytes":21474836480,"docker":"on"}"#,
);

#[test]
fn only_the_requests_of_the_connection_exist() {
    assert_eq!(Request::of("GET", "/enroll"), Ok(Request::Enroll));
    assert_eq!(Request::of("PUT", "/yes"), Ok(Request::Yes));
    assert_eq!(Request::of("PUT", "/program"), Ok(Request::Program));
    assert_eq!(Request::of("GET", "/hello?connection=4"), Ok(Request::Hello { connection: 4, protocol: None }));
    assert_eq!(
        Request::of("GET", "/hello?connection=4&protocol=2"),
        Ok(Request::Hello { connection: 4, protocol: Some(2) }),
    );
    assert_eq!(Request::of("GET", "/events?from=12"), Ok(Request::Events { from: 12 }));

    let refused = [
        ("PUT", "/second"),
        ("GET", "/runs"),
        ("PUT", "/runs/1"),
        ("PUT", "/images/a"),
        ("PUT", "/layers/a"),
        ("GET", "/files/a"),
        ("POST", "/yes"),
        ("GET", "/enroll?code=a"),
        ("GET", "/hello"),
        ("GET", "/hello?connection=4&protocol=1"),
        ("GET", "/hello?protocol=2&connection=4"),
        ("GET", "/events?from=-1"),
        ("GET", "/events?from=1&to=2"),
    ];

    for (method, target) in refused {
        assert_eq!(Request::of(method, target), Err(Refusal::UnknownRequest), "{method} {target}");
    }
}

#[test]
fn only_a_signed_request_has_a_word_and_each_body_a_limit() {
    assert_eq!(Request::Yes.word(), Some(Word::Yes));
    assert_eq!(Request::Program.word(), Some(Word::Program));
    assert_eq!(Request::Enroll.word(), None);
    assert_eq!(Request::Enroll.most_body_bytes(), 0);
    assert!(Request::Yes.most_body_bytes() < Request::Program.most_body_bytes());
}

#[test]
fn an_answer_to_enroll_is_read_within_its_limits() {
    let too_large = " ".repeat(MOST_ENROLL_BYTES + 1);

    assert!(Enroll::read(ENROLL.as_bytes()).is_ok());
    assert_eq!(Enroll::read(too_large.as_bytes()).err(), Some(Refusal::TooLarge));

    for (from, to) in [
        (r#""disk_bytes":5"#, r#""disk_bytes":5,"root":true"#),
        (r#","disk_bytes":5"#, ""),
        (r#""places":3"#, r#""places":0"#),
        (r#""name":"Laptop""#, r#""name":"""#),
        (r#""code":"4k2m-9xq7""#, r#""code":"a b""#),
    ] {
        let changed = ENROLL.replace(from, to);

        assert_eq!(Enroll::read(changed.as_bytes()).err(), Some(Refusal::Malformed), "{to}");
    }
}

#[test]
fn an_answer_to_hello_is_written_as_it_is_read() -> Result<(), Box<dyn std::error::Error>> {
    let hello = Hello::read(HELLO.as_bytes())?;

    assert!(hello.meeting.is_none() && hello.update_refused.is_none() && hello.first.is_none());
    assert_eq!(serde_json::to_string(&hello)?, HELLO);

    let unknown = HELLO.replace(r#""first":0"#, r#""first":0,"user":"root""#);
    let missing = HELLO.replace(r#","first":0"#, "");

    assert_eq!(Hello::read(unknown.as_bytes()).err(), Some(Refusal::Malformed));
    assert_eq!(Hello::read(missing.as_bytes()).err(), Some(Refusal::Malformed));

    Ok(())
}

#[test]
fn an_event_of_room_is_read_and_nothing_more() -> Result<(), Box<dyn std::error::Error>> {
    let room = Event::read(ROOM.as_bytes())?;
    let unknown = ROOM.replace(r#""docker":"on""#, r#""docker":"on","folder":"/""#);
    let other = ROOM.replace(r#""type":"room""#, r#""type":"ends""#);

    assert_eq!(Event::read(serde_json::to_string(&room)?.as_bytes()).ok().map(|_| ()), Some(()));
    assert_eq!(Event::read(unknown.as_bytes()).err(), Some(Refusal::Malformed));
    assert_eq!(Event::read(other.as_bytes()).err(), Some(Refusal::Malformed));

    Ok(())
}

#[test]
fn the_built_in_version_is_read_and_versions_compare_by_number() -> Result<(), Box<dyn std::error::Error>> {
    let release = Release::built()?;
    let version = |text: &str| Version::try_from(text.to_owned());

    assert!(release.lowest <= release.version);
    assert!(version("1.10.0")? > version("1.9.0")?);
    assert!(version("1.0").is_err() && version("1.0.0.0").is_err() && version("01.0.0").is_err());

    Ok(())
}
