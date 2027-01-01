//! A file system that is full, and gets room again.

#![cfg(target_os = "linux")]

mod support;

use std::io::{self, Write};
use std::os::unix::net::UnixStream;
use std::path::{Path, PathBuf};
use std::thread::JoinHandle;
use support::{Frame, Outcome, Receiver, Service, answer};

/// Takes every free byte of the small memory file system a test container has at /dev, until dropped.
struct Filler(PathBuf);

impl Drop for Filler {
    fn drop(&mut self) {
        let _ = std::fs::remove_file(&self.0);
    }
}

impl Filler {
    fn fill(path: &Path) -> Outcome<Self> {
        let filler = Self(path.to_path_buf());
        let mut file = std::fs::File::create(path)?;
        let zeros = vec![0; 1024 * 1024];
        let mut written = 0;
        for size in [zeros.len(), 4096, 1] {
            while let Some(chunk) = zeros.get(..size) {
                if let Err(error) = file.write_all(chunk) {
                    if error.kind() != io::ErrorKind::StorageFull {
                        return Err(error.into());
                    }
                    break;
                }
                written += size;
                if written > 128 * 1024 * 1024 {
                    return Err("/dev is too large to fill".into());
                }
            }
        }
        Ok(filler)
    }
}

fn send(mut driver: UnixStream, text: Vec<u8>) -> JoinHandle<io::Result<UnixStream>> {
    std::thread::spawn(move || driver.write_all(&text).map(|()| driver))
}

/// Reads on to this position, counting how often the receiver is told of the risk.
fn read_to(receiver: &mut Receiver, position: u64, risks: &mut usize) -> Outcome {
    while receiver.position < position {
        match receiver.frame()? {
            Frame::AtRisk => *risks += 1,
            Frame::Ended(_) => return Err("the stream ended early".into()),
            Frame::Bytes(_) => {}
        }
    }
    Ok(())
}

#[test]
fn an_answer_goes_on_in_memory_until_the_disk_has_room_again() -> Outcome {
    let shared = PathBuf::from(format!("/dev/mc-full-{}", std::process::id()));
    let mut service = Service::start("full", Some(shared.clone()), (512, 64))?;
    let [first, second, third] = [("a1", 200), ("a2", 400), ("a3", 3000)]
        .map(|(name, kilobytes)| answer(name, kilobytes * 1024).concat().into_bytes());
    let expected = [first.as_slice(), &second, &third].concat();
    let [first_end, second_end] = [first.len() as u64, (first.len() + second.len()) as u64];

    let driver = service.open("a")?;
    let other = service.open("b")?;
    let driver = send(driver, first.clone()).join().map_err(|_| "driver stopped")??;
    service.wait("a", first_end)?;

    let filler = Filler::fill(&shared.with_extension("filler"))?;
    let driver = send(driver, second.clone()).join().map_err(|_| "driver stopped")??;
    service.wait("a", second_end)?;
    let mut receiver = service.subscribe("a")?;
    let mut risks = 0;
    read_to(&mut receiver, second_end, &mut risks)?;
    assert_eq!(risks, 1);
    assert_eq!(receiver.bytes, expected.get(..second_end as usize).ok_or("short")?);

    // More than the stream may hold in memory: its source waits, and the other one goes on.
    let sending = send(driver, third);
    read_to(&mut receiver, second_end + 400 * 1024, &mut risks)?;
    assert!(!sending.is_finished(), "the source was read past its room in memory");
    let small = answer("b", 64 * 1024).concat().into_bytes();
    drop(send(other, small.clone()).join().map_err(|_| "driver stopped")??);
    let mut free = service.subscribe("b")?;
    let mut others = 0;
    read_to(&mut free, small.len() as u64, &mut others)?;
    assert_eq!((others, free.frame()?), (1, Frame::Ended(2)));
    assert_eq!(free.bytes, small);

    // A receipt for what only stands in memory is accepted on the full disk.
    let confirmed = receiver.position;
    let confirmed = if receiver.bytes.ends_with(b"\n") {
        confirmed
    } else {
        loop {
            if receiver.frame()? == Frame::Bytes(true) {
                break receiver.position;
            }
        }
    };
    service.receipt("a", confirmed)?;

    drop(filler);
    read_to(&mut receiver, expected.len() as u64, &mut risks)?;
    drop(sending.join().map_err(|_| "driver stopped")??);
    assert_eq!(receiver.frame()?, Frame::Ended(2));
    assert_eq!(risks, 1);
    assert_eq!(receiver.bytes, expected);

    // All of it is on disk now: a new program gives everything after the receipt.
    let log = service.kill();
    assert_eq!(log.lines().count(), 2, "one line for each stream that was at risk");
    assert!(!log.contains("recorded"));
    service.run((512, 64))?;
    let mut replay = service.subscribe("a")?.after(confirmed);
    read_to(&mut replay, expected.len() as u64, &mut risks)?;
    assert_eq!(replay.frame()?, Frame::Ended(3));
    assert_eq!(replay.bytes, expected.get(confirmed as usize..).ok_or("short")?);
    Ok(())
}
