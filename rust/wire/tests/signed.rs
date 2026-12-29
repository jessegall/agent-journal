//! One file that PHP signed and Rust reads, and the same four words on both sides.

use aws_lc_rs::signature::{Ed25519KeyPair, KeyPair};
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use serde::Deserialize;
use wire::{Digest, MachineId, MeetingId, OrderKey, Refusal, Version, four_words};

#[derive(Deserialize)]
struct Fixture {
    order_key: String,
    journal_key_digest: String,
    machine_key_digest: String,
    machine: String,
    meeting: String,
    signed_at: u64,
    version: String,
    list_digest: String,
    yes: String,
    program: String,
    words: [String; 4],
}

struct Signed {
    fixture: Fixture,
    order: OrderKey,
    machine: MachineId,
    meeting: MeetingId,
    key: Digest,
}

fn signed() -> Result<Signed, Box<dyn std::error::Error>> {
    let fixture: Fixture = serde_json::from_str(include_str!("fixtures/signed.json"))?;

    Ok(Signed {
        order: OrderKey::from_base64(&fixture.order_key)?,
        machine: MachineId::try_from(fixture.machine.clone())?,
        meeting: MeetingId::try_from(fixture.meeting.clone())?,
        key: Digest::try_from(fixture.machine_key_digest.clone())?,
        fixture,
    })
}

/// The body with one byte of it changed.
fn changed(body: &str, at: usize) -> Vec<u8> {
    let mut bytes = body.as_bytes().to_vec();

    if let Some(byte) = bytes.get_mut(at) {
        *byte = if *byte == b'1' { b'2' } else { b'1' };
    }

    bytes
}

/// A body signed with a key of its own, as a service that was taken over could make one.
fn made_up(word: &str, text: &str) -> Result<(String, String), Box<dyn std::error::Error>> {
    let pair = Ed25519KeyPair::generate()?;
    let signature = pair.sign(format!("{word}\n{text}").as_bytes());
    let body = format!("{}\n{text}\n", STANDARD.encode(signature.as_ref()));

    Ok((STANDARD.encode(pair.public_key().as_ref()), body))
}

#[test]
fn a_yes_php_signed_is_taken() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let body = signed.fixture.yes.as_bytes();

    let yes = signed.order.open_yes(body, &signed.meeting, &signed.key, None)?;
    let again = signed.order.open_yes(body, &signed.meeting, &signed.key, Some(&signed.machine))?;

    assert_eq!(yes.machine, signed.machine);
    assert_eq!(again.signed_at, signed.fixture.signed_at);

    Ok(())
}

#[test]
fn a_program_php_signed_is_taken_with_what_it_carries() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;

    let body = signed.fixture.program.as_bytes();
    let (choice, carried) = signed.order.open_program(body, &signed.machine, &signed.meeting)?;

    assert_eq!(choice.version, Version::try_from(signed.fixture.version.clone())?);
    assert_eq!(choice.list.as_str(), signed.fixture.list_digest);
    assert_eq!(carried, b"the program, its seal and newer keys");

    Ok(())
}

#[test]
fn one_changed_byte_is_refused() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let text_ends = signed.fixture.yes.len() - 1;

    for at in 0..text_ends {
        let body = changed(&signed.fixture.yes, at);

        assert!(signed.order.open_yes(&body, &signed.meeting, &signed.key, None).is_err(), "byte {at}");
    }

    Ok(())
}

#[test]
fn a_yes_for_another_machine_meeting_or_key_is_refused() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let body = signed.fixture.yes.as_bytes();
    let other_machine = MachineId::try_from("01hzother00000000000000000".to_owned())?;
    let other_meeting = MeetingId::try_from("01hzother00000000000000000".to_owned())?;
    let other_key = Digest::of(b"another key");
    let order = &signed.order;

    let machine = order.open_yes(body, &signed.meeting, &signed.key, Some(&other_machine));
    let meeting = order.open_yes(body, &other_meeting, &signed.key, None);
    let key = order.open_yes(body, &signed.meeting, &other_key, None);

    assert_eq!(machine.err(), Some(Refusal::OtherMachine));
    assert_eq!(meeting.err(), Some(Refusal::OtherMeeting));
    assert_eq!(key.err(), Some(Refusal::OtherKey));

    let program = signed.fixture.program.as_bytes();
    let program_machine = order.open_program(program, &other_machine, &signed.meeting);
    let program_meeting = order.open_program(program, &signed.machine, &other_meeting);

    assert_eq!(program_machine.err(), Some(Refusal::OtherMachine));
    assert_eq!(program_meeting.err(), Some(Refusal::OtherMeeting));

    Ok(())
}

#[test]
fn a_yes_never_passes_for_a_program() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;

    let taken = signed.order.open_program(signed.fixture.yes.as_bytes(), &signed.machine, &signed.meeting);

    assert_eq!(taken.err(), Some(Refusal::BadSignature));

    Ok(())
}

#[test]
fn a_yes_and_an_order_key_the_service_made_up_are_refused() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let text = format!(
        r#"{{"machine":"{}","meeting":"{}","key":"{}","signed_at":1}}"#,
        signed.fixture.machine, signed.fixture.meeting, signed.fixture.machine_key_digest,
    );
    let (their_key, body) = made_up("yes", &text)?;
    let with_key = format!(r#"{{"order_key":"{their_key}",{}"#, text.trim_start_matches('{'));
    let (_, carrying_a_key) = made_up("yes", &with_key)?;

    let yes = signed.order.open_yes(body.as_bytes(), &signed.meeting, &signed.key, None);
    let key = signed.order.open_yes(carrying_a_key.as_bytes(), &signed.meeting, &signed.key, None);

    assert_eq!(yes.err(), Some(Refusal::BadSignature));
    assert_eq!(key.err(), Some(Refusal::BadSignature));
    assert!(OrderKey::from_base64(&their_key)?.open_yes(body.as_bytes(), &signed.meeting, &signed.key, None).is_ok());

    Ok(())
}

#[test]
fn a_text_with_an_unknown_or_a_missing_field_is_refused() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let whole = format!(
        r#"{{"machine":"{}","meeting":"{}","key":"{}","signed_at":1}}"#,
        signed.fixture.machine, signed.fixture.meeting, signed.fixture.machine_key_digest,
    );
    let more = whole.replace(r#""signed_at":1"#, r#""signed_at":1,"order_key":"x""#);
    let less = whole.replace(r#","signed_at":1"#, "");

    for text in [more, less] {
        let (their_key, body) = made_up("yes", &text)?;
        let taken = OrderKey::from_base64(&their_key)?.open_yes(body.as_bytes(), &signed.meeting, &signed.key, None);

        assert_eq!(taken.err(), Some(Refusal::Malformed));
    }

    Ok(())
}

#[test]
fn a_text_over_its_limit_is_refused_before_it_is_checked() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let long = format!("{}\n{}\n", "A".repeat(88), " ".repeat(wire::MOST_TEXT_BYTES + 1));

    let taken = signed.order.open_yes(long.as_bytes(), &signed.meeting, &signed.key, None);

    assert_eq!(taken.err(), Some(Refusal::TooLarge));

    Ok(())
}

#[test]
fn both_sides_work_out_the_same_four_words() -> Result<(), Box<dyn std::error::Error>> {
    let signed = signed()?;
    let journal = Digest::try_from(signed.fixture.journal_key_digest.clone())?;

    let words = four_words(&journal, &signed.key, &signed.meeting);

    assert_eq!(words.map(str::to_owned), signed.fixture.words);

    Ok(())
}

#[test]
fn the_list_has_2048_words_and_none_twice() {
    let list: Vec<&str> = include_str!("../../../resources/machines/words.txt").lines().collect();
    let apart: std::collections::BTreeSet<&str> = list.iter().copied().collect();

    assert_eq!((list.len(), apart.len()), (2048, 2048));
}
