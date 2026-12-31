//! Segments turn over, go once confirmed, and are counted again at a start.

mod support;

use message_center::{RecordFile, RecoveryKey, SEGMENT_BYTES};
use serde_json::json;
use support::{Frame, Outcome, Service, answer};

const MEGABYTE: u64 = 1024 * 1024;

#[test]
fn many_segments_go_as_they_are_confirmed_and_a_full_stream_holds_only_its_source() -> Outcome {
    let service = Service::start("rotation", None, (512, 3))?;
    let lines = answer("a", 6 * MEGABYTE as usize);
    let expected = lines.concat().into_bytes();
    let driver = service.follow("a", lines, true)?;
    let mut receiver = service.subscribe("a")?;

    receiver.line_past(2 * MEGABYTE + MEGABYTE / 2)?;
    assert!(!driver.is_finished(), "the source was read past its three segments");
    assert!(service.segments("a")?.len() <= 3);
    let other = answer("b", 64 * 1024);
    let other_length = other.concat().len() as u64;
    let second = service.follow("b", other, true)?;
    let mut free = service.subscribe("b")?;
    free.line_past(other_length)?;
    assert_eq!(free.frame()?, Frame::Ended(2));

    let mut oldest = 0;
    let mut confirm_at = receiver.position;
    loop {
        match receiver.frame()? {
            Frame::Bytes(true) if receiver.position >= confirm_at => {
                service.receipt("a", receiver.position)?;
                let segments = service.segments("a")?;
                assert!(segments.len() <= 3, "{segments:?}");
                let first = segments.first().copied().unwrap_or(oldest);
                assert!(first >= oldest);
                oldest = first;
                confirm_at = receiver.position + MEGABYTE / 2;
            }
            Frame::Ended(kind) => {
                assert_eq!(kind, 2);
                break;
            }
            _ => {}
        }
    }
    assert_eq!(receiver.bytes, expected);
    assert!(oldest >= 4, "only {oldest} segments were turned over");
    service.receipt("a", receiver.position)?;
    assert_eq!(service.segments("a")?, Vec::<u64>::new());
    driver.join().map_err(|_| "driver stopped")??;
    second.join().map_err(|_| "driver stopped")??;
    Ok(())
}

#[test]
fn a_start_counts_what_is_on_disk_and_goes_on_with_the_next_order() -> Outcome {
    let mut service = Service::start("restart", None, (512, 64))?;
    let lines = answer("a", 2 * MEGABYTE as usize + 512 * 1024);
    let expected = lines.concat().into_bytes();
    let driver = service.follow("a", lines, false)?;
    service.wait("a", expected.len() as u64)?;
    let mut receiver = service.subscribe("a")?;
    receiver.line_past(MEGABYTE + MEGABYTE / 4)?;
    let confirmed = receiver.position;
    service.receipt("a", confirmed)?;
    assert_eq!(service.segments("a")?, vec![1, 2]);
    assert_eq!(service.kill(), "");
    drop(receiver);
    let _open = driver.join().map_err(|_| "driver stopped")??;

    let older = service.recovery.join("older");
    std::fs::create_dir(&older)?;
    std::fs::write(older.join("segment-0000000000000000"), [b"JMC1".as_slice(), &[0; 80]].concat())?;
    service.run((3, 64))?;
    assert_eq!(service.call(json!({"action":"subscribe","id":"older"}))?, "cut off\n");

    let others = answer("b", 4 * MEGABYTE as usize);
    let other_bytes = others.concat().into_bytes();
    let second = service.follow("b", others, true)?;
    let mut other = service.subscribe("b")?;
    other.line_past(MEGABYTE - 64 * 1024)?;
    assert!(!second.is_finished(), "the two segments on disk were not counted");
    assert_eq!(service.segments("b")?, vec![0]);
    let order = |id: &str, number: u64| -> Outcome<u64> {
        let folder = service.recovery.join(id);
        let key = RecoveryKey::load(&folder.join("key"))?;
        Ok(RecordFile::open(&folder.join(format!("segment-{number:016x}")), &key)?.order())
    };
    assert!(order("b", 0)? > order("a", 2)?);

    let mut replay = service.subscribe("a")?.after(confirmed);
    loop {
        if let Frame::Ended(kind) = replay.frame()? {
            assert_eq!(kind, 3);
            break;
        }
    }
    assert_eq!(replay.bytes, expected.get(confirmed as usize..).ok_or("short answer")?);
    service.receipt("a", replay.position)?;
    assert_eq!(service.segments("a")?, Vec::<u64>::new());

    let mut confirm_at = other.position;
    loop {
        match other.frame()? {
            Frame::Bytes(true) if other.position >= confirm_at => {
                service.receipt("b", other.position)?;
                confirm_at = other.position + SEGMENT_BYTES as u64 / 2;
            }
            Frame::Ended(kind) => {
                assert_eq!(kind, 2);
                break;
            }
            _ => {}
        }
    }
    assert_eq!(other.bytes, other_bytes);
    second.join().map_err(|_| "driver stopped")??;
    assert_eq!(service.kill().lines().count(), 1, "one line about the older format");
    Ok(())
}
