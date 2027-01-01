//! Recorded driver streams remain independent.

use message_center::{
    BUFFER_LIMIT, BufferBudget, ControlRequest, DiskLedger, Driver, FRAGMENT_BYTES, Frame, Kind, RecordFile,
    RecoveryKey, SEGMENT_BYTES, STREAM_SEGMENTS, SegmentReader, TOTAL_SEGMENTS, authenticate, control_request, kind,
    read, read_fragments, read_from,
};
use serde_json::Value;
use std::io;
use tokio::io::{AsyncWriteExt, BufReader};
use tokio::sync::mpsc;

fn recording(source: &str) -> Vec<String> {
    source
        .lines()
        .filter_map(|line| {
            let entry: Value = serde_json::from_str(line).ok()?;
            (entry.get("direction")?.as_str()? == "out").then(|| entry.get("line")?.as_str().map(str::to_owned))?
        })
        .collect()
}

async fn collect(mut receiver: mpsc::Receiver<Frame>) -> Vec<Frame> {
    let mut frames = Vec::new();
    while let Some(frame) = receiver.recv().await {
        frames.push(frame);
    }
    frames
}

#[tokio::test]
async fn a_partial_line_does_not_hold_another_recording() -> Result<(), Box<dyn std::error::Error>> {
    let claude = recording(include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"));
    let codex = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    let first = claude.first().ok_or("missing recording")?;
    let split = first.len() / 2;
    let (mut writer, source) = tokio::net::UnixStream::pair()?;
    let (a_sender, a_receiver) = mpsc::channel(64);
    let (b_sender, b_receiver) = mpsc::channel(64);
    let a = tokio::spawn(read(1, BufReader::new(source), a_sender));
    writer.write_all(first.get(..split).ok_or("invalid split")?.as_bytes()).await?;
    let b_lines = codex.join("\n") + "\n";
    let (mut b_writer, b_source) = tokio::net::UnixStream::pair()?;
    let write_b = tokio::spawn(async move { b_writer.write_all(b_lines.as_bytes()).await });
    let b = tokio::spawn(read(2, BufReader::new(b_source), b_sender));
    let b_frames = collect(b_receiver).await;
    write_b.await??;
    b.await??;
    assert_eq!(b_frames.len(), codex.len());
    assert!(b_frames.iter().all(|frame| frame.stream == 2));
    writer.write_all(first.get(split..).ok_or("invalid split")?.as_bytes()).await?;
    writer.write_all(b"\n").await?;
    drop(writer);
    let a_frames = collect(a_receiver).await;
    a.await??;
    assert_eq!(a_frames.len(), 1);
    assert_eq!(a_frames.first().ok_or("missing frame")?.stream, 1);
    assert_eq!(a_frames.first().ok_or("missing frame")?.event, serde_json::from_str::<Value>(first)?);
    Ok(())
}

#[tokio::test]
async fn forty_recordings_keep_their_own_stream() -> Result<(), Box<dyn std::error::Error>> {
    let claude = recording(include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"));
    let codex = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    let mut tasks = Vec::new();
    for stream in 0..40 {
        let recording = if stream % 2 == 0 { &claude } else { &codex };
        let bytes = (recording.join("\n") + "\n").into_bytes();
        let expected = recording.len();
        tasks.push(tokio::spawn(async move {
            let (sender, receiver) = mpsc::channel(16);
            let (mut writer, source) = tokio::net::UnixStream::pair()?;
            let writing = tokio::spawn(async move { writer.write_all(&bytes).await });
            let reader = tokio::spawn(read(stream, BufReader::new(source), sender));
            let frames = collect(receiver).await;
            writing.await??;
            reader.await??;
            assert_eq!(frames.len(), expected);
            assert!(frames.iter().all(|frame| frame.stream == stream));
            Ok::<(), Box<dyn std::error::Error + Send + Sync>>(())
        }));
    }
    for task in tasks {
        task.await?.map_err(|error| error.to_string())?;
    }
    Ok(())
}

#[tokio::test]
async fn full_receiver_does_not_hold_another_stream() -> Result<(), Box<dyn std::error::Error>> {
    let (slow_sender, mut slow_receiver) = mpsc::channel(1);
    let (fast_sender, fast_receiver) = mpsc::channel(1);
    let slow = tokio::spawn(read(1, BufReader::new(std::io::Cursor::new(b"{}\n{}\n")), slow_sender));
    let fast = tokio::spawn(read(2, BufReader::new(std::io::Cursor::new(b"{}\n")), fast_sender));
    let fast_frames = collect(fast_receiver).await;
    fast.await??;
    assert_eq!(fast_frames.len(), 1);
    assert!(!slow.is_finished());
    assert!(slow_receiver.recv().await.is_some());
    assert!(slow_receiver.recv().await.is_some());
    slow.await??;
    Ok(())
}

#[tokio::test]
async fn forty_blocked_fragment_receivers_share_one_budget() -> Result<(), Box<dyn std::error::Error>> {
    let budget = BufferBudget::default();
    let mut receivers = Vec::new();
    let mut readers = Vec::new();
    for _ in 0..40 {
        let (sender, receiver) = mpsc::channel(1);
        let source = std::io::Cursor::new(vec![b'x'; FRAGMENT_BYTES * 3]);
        readers.push(tokio::spawn(read_fragments(source, 0, sender, budget.clone())));
        receivers.push(receiver);
    }
    let mut held = Vec::new();
    for receiver in &mut receivers {
        held.push(receiver.recv().await.ok_or("missing fragment")?);
    }
    assert_eq!(held.len(), 40);
    assert!(held.iter().all(|fragment| fragment.bytes.len() <= FRAGMENT_BYTES));
    assert!(budget.used() >= 40 * FRAGMENT_BYTES);
    assert!(budget.used() <= BUFFER_LIMIT);
    drop(held);
    drop(receivers);
    for reader in readers {
        let _ = reader.await?;
    }
    assert_eq!(budget.used(), 0);
    Ok(())
}

#[test]
fn recovery_segment_reservations_obey_both_disk_limits() -> Result<(), Box<dyn std::error::Error>> {
    let ledger = DiskLedger::default();
    let mut held = Vec::new();
    for _ in 0..TOTAL_SEGMENTS / STREAM_SEGMENTS {
        let stream = ledger.stream();
        for _ in 0..STREAM_SEGMENTS {
            held.push(stream.try_reserve().ok_or("reservation refused")?);
        }
        assert!(stream.try_reserve().is_none());
    }
    assert_eq!(ledger.used(), TOTAL_SEGMENTS);
    let another = ledger.stream();
    assert!(another.try_reserve().is_none());
    held.pop();
    assert!(another.try_reserve().is_some());
    drop(held);
    assert_eq!(ledger.used(), 0);
    Ok(())
}

#[tokio::test]
async fn sealed_segment_refuses_to_fit_an_overflowing_fragment() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-segment-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let path = folder.join("segment");
    let mut records = RecordFile::create(&path, &key)?;
    let source = std::io::Cursor::new(vec![b'x'; SEGMENT_BYTES + FRAGMENT_BYTES]);
    let (sender, mut receiver) = mpsc::channel(1);
    let reader = tokio::spawn(read_fragments(source, 0, sender, BufferBudget::default()));
    let mut refused = false;
    while let Some(fragment) = receiver.recv().await {
        if !records.fits_fragment(&fragment) {
            refused = true;
            break;
        }
        records.append_fragment(&fragment)?;
    }
    assert!(refused);
    assert!(std::fs::metadata(&path)?.len() <= SEGMENT_BYTES as u64);
    drop(receiver);
    let _ = reader.await?;
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[tokio::test]
async fn retained_segments_preserve_order_after_acknowledged_prefix_is_removed()
-> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-segments-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let (sender, mut receiver) = mpsc::channel(1);
    let task = tokio::spawn(read_fragments(std::io::Cursor::new(b"one\ntwo\n"), 0, sender, BufferBudget::default()));
    for number in 0..2 {
        let fragment = receiver.recv().await.ok_or("missing fragment")?;
        let path = folder.join(format!("segment-{number:016x}"));
        RecordFile::create(&path, &key)?.append_fragment(&fragment)?;
    }
    task.await??;
    let mut reader = SegmentReader::open(&folder, 0)?;
    assert_eq!(reader.next_fragment()?.ok_or("missing first")?.2, b"one\n");
    assert_eq!(reader.next_fragment()?.ok_or("missing second")?.2, b"two\n");
    assert!(reader.next_fragment()?.is_none());
    std::fs::remove_file(folder.join("segment-0000000000000000"))?;
    assert!(SegmentReader::open(&folder, 0).is_err());
    let mut reader = SegmentReader::open(&folder, 4)?;
    assert_eq!(reader.next_fragment()?.ok_or("missing retained fragment")?.2, b"two\n");
    assert!(reader.next_fragment()?.is_none());
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[tokio::test]
async fn fragments_preserve_split_utf8_and_large_lines() -> Result<(), Box<dyn std::error::Error>> {
    let (mut writer, source) = tokio::io::duplex(1);
    let writing = tokio::spawn(async move { writer.write_all("é\n".as_bytes()).await });
    let (sender, mut receiver) = mpsc::channel(1);
    let reading = tokio::spawn(read_fragments(BufReader::new(source), 0, sender, BufferBudget::default()));
    let mut bytes = Vec::new();
    while let Some(fragment) = receiver.recv().await {
        assert!(std::str::from_utf8(&fragment.bytes).is_ok());
        bytes.extend_from_slice(&fragment.bytes);
    }
    writing.await??;
    reading.await??;
    assert_eq!(bytes, "é\n".as_bytes());

    let mut line = vec![b'x'; 300_000];
    line.push(b'\n');
    let (sender, mut receiver) = mpsc::channel(1);
    let reading = tokio::spawn(read_fragments(std::io::Cursor::new(line.clone()), 0, sender, BufferBudget::default()));
    let mut rebuilt = Vec::new();
    while let Some(fragment) = receiver.recv().await {
        assert!(fragment.bytes.len() <= FRAGMENT_BYTES);
        rebuilt.extend_from_slice(&fragment.bytes);
    }
    reading.await??;
    assert_eq!(rebuilt, line);
    Ok(())
}

#[tokio::test]
async fn oversized_frame_is_refused() {
    let bytes = vec![b'x'; message_center::FRAME_LIMIT + 1];
    let (sender, _receiver) = mpsc::channel(1);
    let result = read(1, BufReader::new(std::io::Cursor::new(bytes)), sender).await;
    assert_eq!(result.err().map(|error| error.kind()), Some(std::io::ErrorKind::InvalidData));
}

#[tokio::test]
async fn closed_socket_with_partial_line_is_interrupted() -> Result<(), Box<dyn std::error::Error>> {
    let (mut writer, source) = tokio::net::UnixStream::pair()?;
    let (sender, mut receiver) = mpsc::channel(1);
    let reader = tokio::spawn(read(1, BufReader::new(source), sender));
    writer.write_all(b"{\"incomplete\":").await?;
    drop(writer);
    let result = reader.await?;
    assert_eq!(result.err().map(|error| error.kind()), Some(std::io::ErrorKind::UnexpectedEof));
    assert!(receiver.recv().await.is_none());
    Ok(())
}

#[tokio::test]
async fn control_requires_the_key() -> Result<(), Box<dyn std::error::Error>> {
    let key = [7; 32];
    let signing = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, &key);
    let proof = ring::hmac::sign(&signing, b"journal message center control");
    let (mut writer, mut reader) = tokio::net::UnixStream::pair()?;
    writer.write_all(proof.as_ref()).await?;
    authenticate(&mut reader, &key).await?;
    let (mut writer, mut reader) = tokio::net::UnixStream::pair()?;
    writer.write_all(&[0; 32]).await?;
    assert_eq!(
        authenticate(&mut reader, &key).await.err().map(|error| error.kind()),
        Some(std::io::ErrorKind::PermissionDenied)
    );
    Ok(())
}

#[tokio::test]
async fn control_requests_cannot_name_paths() -> Result<(), Box<dyn std::error::Error>> {
    let (mut writer, mut reader) = tokio::net::UnixStream::pair()?;
    let bytes = br#"{"action":"receipt","id":"run-1","position":42}"#;
    writer.write_u32(bytes.len() as u32).await?;
    writer.write_all(bytes).await?;
    assert_eq!(control_request(&mut reader).await?, ControlRequest::Receipt("run-1".into(), 42));
    let (mut writer, mut reader) = tokio::net::UnixStream::pair()?;
    let bytes = br#"{"action":"follow","id":"../outside"}"#;
    writer.write_u32(bytes.len() as u32).await?;
    writer.write_all(bytes).await?;
    assert!(control_request(&mut reader).await.is_err());
    Ok(())
}

#[tokio::test]
async fn resumed_frames_keep_their_source_positions() -> Result<(), Box<dyn std::error::Error>> {
    let (sender, receiver) = mpsc::channel(2);
    let reader = tokio::spawn(read_from(7, 10, BufReader::new(std::io::Cursor::new(b"{}\n{}\n")), sender));
    let frames = collect(receiver).await;
    reader.await??;
    assert_eq!(frames.iter().map(|frame| frame.position).collect::<Vec<_>>(), vec![13, 16]);
    Ok(())
}

#[test]
fn recovery_key_is_private_and_never_replaced() -> Result<(), Box<dyn std::error::Error>> {
    use std::os::unix::fs::PermissionsExt;
    let path = std::env::temp_dir().join(format!("message-center-key-{}", std::process::id()));
    let key = RecoveryKey::create(&path)?;
    assert_eq!(std::fs::metadata(&path)?.permissions().mode() & 0o777, 0o600);
    assert!(RecoveryKey::create(&path).is_err());
    let records = path.with_extension("records");
    RecordFile::create(&records, &key)?.append(b"example")?;
    let loaded = RecoveryKey::load(&path)?;
    assert_eq!(RecordFile::open(&records, &loaded)?.next_record()?, Some(b"example".to_vec()));
    std::fs::remove_file(records)?;
    std::fs::remove_file(path)?;
    Ok(())
}

#[test]
fn recovery_replays_complete_records_and_refuses_a_torn_tail() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-records-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let path = folder.join("records");
    let mut records = RecordFile::create(&path, &key)?;
    records.append(b"first")?;
    records.append(b"second")?;
    drop(records);
    let mut replay = RecordFile::open(&path, &key)?;
    assert_eq!(replay.next_record()?, Some(b"first".to_vec()));
    assert_eq!(replay.next_record()?, Some(b"second".to_vec()));
    assert_eq!(replay.next_record()?, None);
    assert!(replay.append(b"again").is_err());
    drop(replay);
    let file = std::fs::OpenOptions::new().write(true).open(&path)?;
    file.set_len(file.metadata()?.len() - 1)?;
    let mut replay = RecordFile::open(&path, &key)?;
    assert_eq!(replay.next_record()?, Some(b"first".to_vec()));
    assert!(replay.next_record().is_err());
    assert!(replay.append(b"again").is_err());
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn fragment_replay_rejects_an_oversized_record_length() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::Write;
    let folder = std::env::temp_dir().join(format!("message-center-length-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let path = folder.join("records");
    drop(RecordFile::create(&path, &key)?);
    std::fs::OpenOptions::new().append(true).open(&path)?.write_all(&100_000u32.to_be_bytes())?;
    let mut records = RecordFile::open(&path, &key)?;
    assert_eq!(records.next_fragment().err().map(|error| error.kind()), Some(io::ErrorKind::InvalidData));
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn recovery_authenticates_the_segment_creation_order() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::{Seek, SeekFrom, Write};
    let folder = std::env::temp_dir().join(format!("message-center-order-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let path = folder.join("segment");
    let mut records = RecordFile::create_ordered(&path, &key, 17)?;
    records.append(b"example")?;
    drop(records);
    assert_eq!(RecordFile::open(&path, &key)?.order(), 17);
    let mut file = std::fs::OpenOptions::new().write(true).open(&path)?;
    file.seek(SeekFrom::Start(4))?;
    file.write_all(&18u64.to_be_bytes())?;
    drop(file);
    assert!(RecordFile::open(&path, &key).is_err());
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn recovery_keeps_the_position_with_each_frame() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-positions-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let path = folder.join("records");
    let frame = Frame { stream: 7, position: 31, event: serde_json::json!({"type":"result"}) };
    let mut records = RecordFile::create(&path, &key)?;
    records.append_frame(&frame)?;
    drop(records);
    let mut replay = RecordFile::open(&path, &key)?;
    assert_eq!(replay.next_frame()?, Some(frame));
    assert_eq!(replay.next_frame()?, None);
    drop(replay);
    let next = folder.join("next");
    let (mut resumed, position) = RecordFile::continue_in(&path, &next, &key, 7)?;
    assert_eq!(position, 31);
    resumed.append_frame(&Frame { stream: 7, position: 40, event: serde_json::json!({"type":"result"}) })?;
    drop(resumed);
    let mut replay = RecordFile::open(&next, &key)?;
    assert_eq!(replay.next_frame()?.ok_or("missing frame")?.position, 40);
    assert!(replay.next_frame()?.is_none());
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[tokio::test]
async fn recorded_frames_continue_at_the_last_sealed_position() -> Result<(), Box<dyn std::error::Error>> {
    let lines = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    let split = lines.len() / 2;
    let first = lines.get(..split).ok_or("missing first part")?.join("\n") + "\n";
    let second = lines.get(split..).ok_or("missing second part")?.join("\n") + "\n";
    let folder = std::env::temp_dir().join(format!("message-center-resume-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key = RecoveryKey::create(&folder.join("key"))?;
    let first_path = folder.join("first");
    let second_path = folder.join("second");
    let (sender, receiver) = mpsc::channel(16);
    let reader = tokio::spawn(read(1, BufReader::new(std::io::Cursor::new(first.into_bytes())), sender));
    let frames = collect(receiver).await;
    reader.await??;
    let mut records = RecordFile::create(&first_path, &key)?;
    for frame in &frames {
        records.append_frame(frame)?;
    }
    drop(records);
    let (mut records, position) = RecordFile::continue_in(&first_path, &second_path, &key, 1)?;
    let (sender, receiver) = mpsc::channel(16);
    let reader =
        tokio::spawn(read_from(1, position, BufReader::new(std::io::Cursor::new(second.into_bytes())), sender));
    for frame in collect(receiver).await {
        records.append_frame(&frame)?;
    }
    reader.await??;
    drop(records);
    let mut events = Vec::new();
    for path in [first_path, second_path] {
        let mut replay = RecordFile::open(&path, &key)?;
        while let Some(frame) = replay.next_frame()? {
            events.push(frame.event);
        }
    }
    let expected: Vec<Value> = lines.iter().map(|line| serde_json::from_str(line)).collect::<Result<_, _>>()?;
    assert_eq!(events, expected);
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn executable_resumes_a_recording_after_a_partial_line() -> Result<(), Box<dyn std::error::Error>> {
    process_restart("claude", include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"))?;
    process_restart("codex", include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"))?;
    Ok(())
}

fn process_restart(name: &str, recording_source: &str) -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-process-{}-{name}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key_path = folder.join("key");
    let key = RecoveryKey::create(&key_path)?;
    let source = folder.join("source");
    let first = folder.join("first");
    let second = folder.join("second");
    let lines = recording(recording_source);
    let a = lines.first().ok_or("missing first event")?;
    let b = lines.get(1).ok_or("missing second event")?;
    let split = b.len() / 2;
    let prefix = format!("{a}\n{}", b.get(..split).ok_or("invalid split")?);
    std::fs::write(&source, prefix)?;
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("record")
        .arg(&key_path)
        .arg(&source)
        .arg("-")
        .arg(&first)
        .status()?;
    assert!(!status.success());
    use std::io::Write;
    std::fs::OpenOptions::new().append(true).open(&first)?.write_all(&[0, 0])?;
    std::fs::write(&source, format!("{a}\n{b}\n"))?;
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("record")
        .arg(&key_path)
        .arg(&source)
        .arg(&first)
        .arg(&second)
        .status()?;
    assert!(status.success());
    let mut events = Vec::new();
    for (number, path) in [first, second].into_iter().enumerate() {
        let mut records = RecordFile::open(&path, &key)?;
        loop {
            match records.next_frame() {
                Ok(Some(frame)) => events.push(frame.event),
                Ok(None) if number == 1 => break,
                Err(error) if number == 0 && error.kind() == std::io::ErrorKind::UnexpectedEof => break,
                _ => return Err("unexpected recovery end".into()),
            }
        }
    }
    assert_eq!(events, vec![serde_json::from_str::<Value>(a)?, serde_json::from_str::<Value>(b)?]);
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn executable_records_two_streams_in_one_process() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-two-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key_path = folder.join("key");
    let key = RecoveryKey::create(&key_path)?;
    let mut command = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"));
    command.arg("record").arg(&key_path);
    let sources = [
        include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"),
        include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"),
    ];
    for (number, source) in sources.iter().enumerate() {
        let input = folder.join(format!("input-{number}"));
        let output = folder.join(format!("output-{number}"));
        std::fs::write(&input, recording(source).join("\n") + "\n")?;
        command.arg(input).arg("-").arg(output);
    }
    assert!(command.status()?.success());
    for (number, source) in sources.iter().enumerate() {
        let mut records = RecordFile::open(&folder.join(format!("output-{number}")), &key)?;
        let mut events = Vec::new();
        while let Some(frame) = records.next_frame()? {
            assert_eq!(frame.stream, number as u64);
            events.push(frame.event);
        }
        let expected: Vec<Value> =
            recording(source).iter().map(|line| serde_json::from_str(line)).collect::<Result<_, _>>()?;
        assert_eq!(events, expected);
    }
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn killed_program_finds_its_last_segment() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-kill-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let store = folder.join("store");
    let source = folder.join("source");
    let lines = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    if lines.is_empty() {
        return Err("missing recorded events".into());
    }
    let expected: Vec<Value> =
        lines.iter().cycle().take(200).map(|line| serde_json::from_str(line)).collect::<Result<_, _>>()?;
    let contents = lines.iter().cycle().take(200).cloned().collect::<Vec<_>>().join("\n") + "\n";
    std::fs::write(&source, &contents)?;
    let mut child = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("auto")
        .arg(&store)
        .arg(&source)
        .spawn()?;
    let first = store.join("segment-0000000000000000");
    loop {
        if std::fs::metadata(&first).map(|metadata| metadata.len() > 4096).unwrap_or(false) {
            break;
        }
        if child.try_wait()?.is_some() {
            return Err("reader ended before interruption".into());
        }
        std::thread::yield_now();
    }
    let key = RecoveryKey::load(&store.join("key"))?;
    loop {
        let mut records = RecordFile::open(&first, &key)?;
        let mut position = 0;
        while let Ok(Some(frame)) = records.next_frame() {
            position = frame.position;
        }
        if position >= (contents.len() / 2) as u64 {
            break;
        }
        if child.try_wait()?.is_some() {
            return Err("reader ended before halfway".into());
        }
        std::thread::yield_now();
    }
    child.kill()?;
    child.wait()?;
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("auto")
        .arg(&store)
        .arg(&source)
        .status()?;
    assert!(status.success());
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("auto")
        .arg(&store)
        .arg(&source)
        .status()?;
    assert!(status.success());
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("auto")
        .arg(&store)
        .arg(&source)
        .status()?;
    assert!(status.success());
    let mut events = Vec::new();
    for (number, path) in [
        first,
        store.join("segment-0000000000000001"),
        store.join("segment-0000000000000002"),
        store.join("segment-0000000000000003"),
    ]
    .into_iter()
    .enumerate()
    {
        let mut records = RecordFile::open(&path, &key)?;
        loop {
            match records.next_frame() {
                Ok(Some(frame)) => events.push(frame.event),
                Ok(None) => break,
                Err(error)
                    if number == 0
                        && matches!(
                            error.kind(),
                            std::io::ErrorKind::UnexpectedEof | std::io::ErrorKind::InvalidData
                        ) =>
                {
                    break;
                }
                Err(error) => return Err(error.into()),
            }
        }
    }
    assert_eq!(events, expected);
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn executable_replays_only_unconfirmed_frames() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-receipt-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let store = folder.join("store");
    let source = folder.join("source");
    let lines = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    std::fs::write(&source, lines.join("\n") + "\n")?;
    let program = env!("CARGO_BIN_EXE_message-center");
    assert!(std::process::Command::new(program).arg("auto").arg(&store).arg(&source).status()?.success());
    let first = folder.join("delivery-1");
    assert!(std::process::Command::new(program).arg("deliver").arg(&store).arg(&first).status()?.success());
    let output = std::fs::read_to_string(first)?;
    let frames: Vec<Value> = output.lines().map(serde_json::from_str).collect::<Result<_, _>>()?;
    let halfway = frames.len() / 2;
    let position = frames
        .get(halfway)
        .and_then(|frame| frame.get("position"))
        .and_then(Value::as_u64)
        .ok_or("missing position")?;
    assert!(
        std::process::Command::new(program).arg("receipt").arg(&store).arg(position.to_string()).status()?.success()
    );
    let second = folder.join("delivery-2");
    assert!(std::process::Command::new(program).arg("deliver").arg(&store).arg(&second).status()?.success());
    let output = std::fs::read_to_string(second)?;
    let resent: Vec<Value> = output.lines().map(serde_json::from_str).collect::<Result<_, _>>()?;
    assert_eq!(resent, frames.get(halfway + 1..).ok_or("missing remaining frames")?);
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn executable_gives_concurrent_streams_separate_keys_and_segments() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-private-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let mut command = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"));
    command.arg("auto");
    let sources = [
        include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"),
        include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"),
    ];
    for (number, source) in sources.iter().enumerate() {
        let input = folder.join(format!("input-{number}"));
        std::fs::write(&input, recording(source).join("\n") + "\n")?;
        command.arg(folder.join(format!("store-{number}"))).arg(input);
    }
    assert!(command.status()?.success());
    let first_key = std::fs::read(folder.join("store-0/key"))?;
    let second_key = std::fs::read(folder.join("store-1/key"))?;
    assert!(first_key != second_key);
    for (number, source) in sources.iter().enumerate() {
        let store = folder.join(format!("store-{number}"));
        let key = RecoveryKey::load(&store.join("key"))?;
        let mut records = RecordFile::open(&store.join("segment-0000000000000000"), &key)?;
        let mut events = Vec::new();
        while let Some(frame) = records.next_frame()? {
            events.push(frame.event);
        }
        let expected: Vec<Value> =
            recording(source).iter().map(|line| serde_json::from_str(line)).collect::<Result<_, _>>()?;
        assert_eq!(events, expected);
    }
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn executable_records_forty_streams() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-forty-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let sources = [
        recording(include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl")),
        recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl")),
    ];
    let mut command = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"));
    command.arg("auto");
    for number in 0..40 {
        let input = folder.join(format!("input-{number}"));
        let lines = sources.get(number % 2).ok_or("missing recording")?;
        std::fs::write(&input, lines.get(..3).ok_or("missing events")?.join("\n") + "\n")?;
        command.arg(folder.join(format!("store-{number}"))).arg(input);
    }
    assert!(command.status()?.success());
    for number in 0..40 {
        let store = folder.join(format!("store-{number}"));
        let key = RecoveryKey::load(&store.join("key"))?;
        let mut records = RecordFile::open(&store.join("segment-0000000000000000"), &key)?;
        let mut events = Vec::new();
        while let Some(frame) = records.next_frame()? {
            events.push(frame.event);
        }
        let lines = sources.get(number % 2).ok_or("missing recording")?;
        let expected: Vec<Value> = lines
            .get(..3)
            .ok_or("missing events")?
            .iter()
            .map(|line| serde_json::from_str(line))
            .collect::<Result<_, _>>()?;
        assert_eq!(events, expected);
    }
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn slow_socket_receiver_does_not_hold_another_delivery() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::Read;
    let folder = std::env::temp_dir().join(format!("message-center-slow-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let a = folder.join("a");
    let b = folder.join("b");
    std::fs::create_dir(&a)?;
    std::fs::create_dir(&b)?;
    let event: Value = serde_json::from_str(
        recording(include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"))
            .first()
            .ok_or("missing event")?,
    )?;
    assert!(event.to_string().len() * 100 > 512 * 1024);
    for (store, count) in [(&a, 100), (&b, 1)] {
        let key = RecoveryKey::create(&store.join("key"))?;
        let mut records = RecordFile::create(&store.join("segment-0000000000000000"), &key)?;
        for position in 1..=count {
            records.append_frame(&Frame { stream: 0, position, event: event.clone() })?;
        }
    }
    let a_socket = folder.join("a.sock");
    let b_socket = folder.join("b.sock");
    let a_listener = std::os::unix::net::UnixListener::bind(&a_socket)?;
    let b_listener = std::os::unix::net::UnixListener::bind(&b_socket)?;
    let mut child = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("send")
        .arg(&a)
        .arg(&a_socket)
        .arg(&b)
        .arg(&b_socket)
        .spawn()?;
    let (slow, _) = a_listener.accept()?;
    let (mut fast, _) = b_listener.accept()?;
    let mut output = String::new();
    fast.read_to_string(&mut output)?;
    assert_eq!(output.lines().count(), 1);
    assert!(child.try_wait()?.is_none());
    drop(slow);
    child.wait()?;
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn service_answers_its_health_check() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::BufRead;
    let program = env!("CARGO_BIN_EXE_message-center");
    let mut child = std::process::Command::new(program).arg("serve").stdout(std::process::Stdio::piped()).spawn()?;
    let output = child.stdout.take().ok_or("missing output")?;
    let mut output = std::io::BufReader::new(output);
    let mut ready = String::new();
    output.read_line(&mut ready)?;
    assert_eq!(ready.trim(), "ready");
    let status = std::process::Command::new(program).arg("up").status()?;
    child.kill()?;
    child.wait()?;
    assert!(status.success());
    Ok(())
}

#[test]
fn service_control_socket_refuses_an_unknown_key() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::{BufRead, Read, Write};
    use std::os::unix::fs::PermissionsExt;
    let folder = std::env::temp_dir().join(format!("message-center-control-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let key_path = folder.join("control.key");
    let key = [8; 32];
    std::fs::write(&key_path, key)?;
    let path = folder.join("control.sock");
    let program = env!("CARGO_BIN_EXE_message-center");
    let mut child = std::process::Command::new(program)
        .arg("serve")
        .env("MESSAGE_CENTER_HEALTH_PORT", "54720")
        .env("MESSAGE_CENTER_CONTROL_SOCKET", &path)
        .env("MESSAGE_CENTER_CONTROL_KEY_FILE", &key_path)
        .stdout(std::process::Stdio::piped())
        .spawn()?;
    let output = child.stdout.take().ok_or("missing output")?;
    let mut output = std::io::BufReader::new(output);
    let mut ready = String::new();
    output.read_line(&mut ready)?;
    assert_eq!(ready.trim(), "ready");
    assert_eq!(std::fs::metadata(&path)?.permissions().mode() & 0o777, 0o600);
    let mut wrong = std::os::unix::net::UnixStream::connect(&path)?;
    wrong.write_all(&[0; 32])?;
    let mut answer = Vec::new();
    wrong.read_to_end(&mut answer)?;
    assert!(answer.is_empty());
    let signing = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, &key);
    let proof = ring::hmac::sign(&signing, b"journal message center control");
    let mut correct = std::os::unix::net::UnixStream::connect(&path)?;
    correct.write_all(proof.as_ref())?;
    correct.shutdown(std::net::Shutdown::Write)?;
    let mut answer = String::new();
    correct.read_to_string(&mut answer)?;
    assert_eq!(answer, "ready\n");
    child.kill()?;
    child.wait()?;
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

fn control_call(path: &std::path::Path, key: &[u8; 32], value: Value) -> Result<String, Box<dyn std::error::Error>> {
    use std::io::{Read, Write};
    let mut socket = std::os::unix::net::UnixStream::connect(path)?;
    let key = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, key);
    let proof = ring::hmac::sign(&key, b"journal message center control");
    socket.write_all(proof.as_ref())?;
    let mut ready = [0; 6];
    socket.read_exact(&mut ready)?;
    assert_eq!(&ready, b"ready\n");
    let body = serde_json::to_vec(&value)?;
    socket.write_all(&(body.len() as u32).to_be_bytes())?;
    socket.write_all(&body)?;
    let mut response = String::new();
    socket.read_to_string(&mut response)?;
    Ok(response)
}

fn received_line(socket: &mut std::os::unix::net::UnixStream) -> io::Result<(u64, Vec<u8>)> {
    use std::io::Read;
    let mut line = Vec::new();
    loop {
        let mut length = [0; 4];
        socket.read_exact(&mut length)?;
        let length = u32::from_be_bytes(length) as usize;
        if !(10..=FRAGMENT_BYTES + 9).contains(&length) {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut position = [0; 8];
        socket.read_exact(&mut position)?;
        let mut complete = [0; 1];
        socket.read_exact(&mut complete)?;
        let mut bytes = vec![0; length - 9];
        socket.read_exact(&mut bytes)?;
        line.extend_from_slice(&bytes);
        if complete == [1] {
            return Ok((u64::from_be_bytes(position), line));
        }
        if complete != [0] {
            return Err(io::ErrorKind::InvalidData.into());
        }
    }
}

fn subscribe_call(
    path: &std::path::Path,
    key: &[u8; 32],
    id: &str,
) -> Result<std::os::unix::net::UnixStream, Box<dyn std::error::Error>> {
    use std::io::{Read, Write};
    let mut socket = std::os::unix::net::UnixStream::connect(path)?;
    let signing = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, key);
    socket.write_all(ring::hmac::sign(&signing, b"journal message center control").as_ref())?;
    let mut greeting = [0; 6];
    socket.read_exact(&mut greeting)?;
    if &greeting != b"ready\n" {
        return Err("control refused".into());
    }
    let body = serde_json::to_vec(&serde_json::json!({"action":"subscribe","id":id}))?;
    socket.write_all(&(body.len() as u32).to_be_bytes())?;
    socket.write_all(&body)?;
    let mut accepted = [0; 3];
    socket.read_exact(&mut accepted)?;
    if &accepted != b"ok\n" {
        return Err("subscription refused".into());
    }
    Ok(socket)
}

#[test]
fn service_follows_stops_and_keeps_a_receipt() -> Result<(), Box<dyn std::error::Error>> {
    use std::io::{BufRead, Read, Write};
    let folder = std::env::temp_dir().join(format!("message-center-operations-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let drivers = folder.join("drivers");
    let recovery = folder.join("recovery");
    std::fs::create_dir(&drivers)?;
    std::fs::create_dir(&recovery)?;
    let listener = std::os::unix::net::UnixListener::bind(drivers.join("run-1"))?;
    let key = [9; 32];
    let key_path = folder.join("key");
    std::fs::write(&key_path, key)?;
    let control = folder.join("control.sock");
    let mut child = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("serve")
        .env("MESSAGE_CENTER_HEALTH_PORT", "54721")
        .env("MESSAGE_CENTER_CONTROL_SOCKET", &control)
        .env("MESSAGE_CENTER_CONTROL_KEY_FILE", &key_path)
        .env("MESSAGE_CENTER_DRIVER_FOLDER", &drivers)
        .env("MESSAGE_CENTER_RECOVERY_FOLDER", &recovery)
        .stdout(std::process::Stdio::piped())
        .spawn()?;
    let mut output = std::io::BufReader::new(child.stdout.take().ok_or("missing output")?);
    let mut ready = String::new();
    output.read_line(&mut ready)?;
    assert_eq!(ready.trim(), "ready");
    assert_eq!(control_call(&control, &key, serde_json::json!({"action":"follow","id":"run-1"}))?, "ok\n");
    let (mut driver, _) = listener.accept()?;
    let recording = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    let event = recording.first().ok_or("missing event")?;
    driver.write_all(event.as_bytes())?;
    driver.write_all(b"\n")?;
    let position = (event.len() + 1) as u64;
    assert_eq!(
        control_call(&control, &key, serde_json::json!({"action":"wait","id":"run-1","position":position}))?,
        "ok\n"
    );
    let mut subscription = std::os::unix::net::UnixStream::connect(&control)?;
    let signing = ring::hmac::Key::new(ring::hmac::HMAC_SHA256, &key);
    let proof = ring::hmac::sign(&signing, b"journal message center control");
    subscription.write_all(proof.as_ref())?;
    let mut greeting = [0; 6];
    subscription.read_exact(&mut greeting)?;
    assert_eq!(&greeting, b"ready\n");
    let body = serde_json::to_vec(&serde_json::json!({"action":"subscribe","id":"run-1"}))?;
    subscription.write_all(&(body.len() as u32).to_be_bytes())?;
    subscription.write_all(&body)?;
    let mut accepted = [0; 3];
    subscription.read_exact(&mut accepted)?;
    assert_eq!(&accepted, b"ok\n");
    let (end, line) = received_line(&mut subscription)?;
    assert_eq!(end, position);
    assert_eq!(line, format!("{event}\n").as_bytes());
    let second = recording.get(1).ok_or("missing second event")?;
    let response = std::thread::scope(|scope| -> Result<String, Box<dyn std::error::Error>> {
        let sending = scope.spawn(|| -> io::Result<()> {
            driver.write_all(second.as_bytes())?;
            driver.write_all(b"\n")
        });
        let response =
            control_call(&control, &key, serde_json::json!({"action":"receipt","id":"run-1","position":position}))?;
        sending.join().map_err(|_| "driver stopped")??;
        Ok(response)
    })?;
    assert_eq!(response, "ok\n");
    drop(subscription);
    let mut subscription = loop {
        let mut socket = std::os::unix::net::UnixStream::connect(&control)?;
        socket.write_all(proof.as_ref())?;
        let mut greeting = [0; 6];
        socket.read_exact(&mut greeting)?;
        let body = serde_json::to_vec(&serde_json::json!({"action":"subscribe","id":"run-1"}))?;
        socket.write_all(&(body.len() as u32).to_be_bytes())?;
        socket.write_all(&body)?;
        let mut response = [0; 3];
        socket.read_exact(&mut response)?;
        if &response == b"ok\n" {
            break socket;
        }
        if child.try_wait()?.is_some() {
            return Err("service stopped".into());
        }
        std::thread::yield_now();
    };
    let (_, line) = received_line(&mut subscription)?;
    assert_eq!(line, format!("{second}\n").as_bytes());
    assert_eq!(control_call(&control, &key, serde_json::json!({"action":"stop","id":"run-1"}))?, "ok\n");
    let mut byte = [0; 1];
    assert_eq!(driver.read(&mut byte)?, 0);
    let stream = recovery.join("run-1");
    let stored_key = RecoveryKey::load(&stream.join("key"))?;
    let mut records = RecordFile::open(&stream.join("segment-0000000000000000"), &stored_key)?;
    let mut bytes = Vec::new();
    while let Some((_, complete, part)) = records.next_fragment()? {
        bytes.extend_from_slice(&part);
        if complete {
            break;
        }
    }
    assert_eq!(bytes, format!("{event}\n").as_bytes());
    assert_eq!(std::fs::read(stream.join("receipt"))?, position.to_be_bytes());
    let interrupted = std::os::unix::net::UnixListener::bind(drivers.join("run-2"))?;
    assert_eq!(control_call(&control, &key, serde_json::json!({"action":"follow","id":"run-2"}))?, "ok\n");
    let (mut driver, _) = interrupted.accept()?;
    let mut receiver = subscribe_call(&control, &key, "run-2")?;
    driver.write_all(b"partial")?;
    driver.shutdown(std::net::Shutdown::Write)?;
    let mut partial = Vec::new();
    loop {
        let mut length = [0; 4];
        receiver.read_exact(&mut length)?;
        let length = u32::from_be_bytes(length) as usize;
        if !(9..=FRAGMENT_BYTES + 9).contains(&length) {
            return Err("invalid fragment".into());
        }
        let mut position = [0; 8];
        receiver.read_exact(&mut position)?;
        let mut kind = [0; 1];
        receiver.read_exact(&mut kind)?;
        let mut bytes = vec![0; length - 9];
        receiver.read_exact(&mut bytes)?;
        if kind == [3] {
            break;
        }
        if kind != [0] {
            return Err("expected interrupted fragment".into());
        }
        partial.extend_from_slice(&bytes);
    }
    assert_eq!(partial, b"partial");
    child.kill()?;
    child.wait()?;
    let mut child = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("serve")
        .env("MESSAGE_CENTER_HEALTH_PORT", "54721")
        .env("MESSAGE_CENTER_CONTROL_SOCKET", &control)
        .env("MESSAGE_CENTER_CONTROL_KEY_FILE", &key_path)
        .env("MESSAGE_CENTER_DRIVER_FOLDER", &drivers)
        .env("MESSAGE_CENTER_RECOVERY_FOLDER", &recovery)
        .stdout(std::process::Stdio::piped())
        .spawn()?;
    let mut output = std::io::BufReader::new(child.stdout.take().ok_or("missing output")?);
    let mut ready = String::new();
    output.read_line(&mut ready)?;
    assert_eq!(ready.trim(), "ready");
    let mut replay = subscribe_call(&control, &key, "run-1")?;
    let (_, line) = received_line(&mut replay)?;
    assert_eq!(line, format!("{second}\n").as_bytes());
    let mut length = [0; 4];
    replay.read_exact(&mut length)?;
    assert_eq!(u32::from_be_bytes(length), 9);
    let mut terminal = [0; 9];
    replay.read_exact(&mut terminal)?;
    assert_eq!(terminal.last(), Some(&3));
    drop(replay);
    std::fs::remove_file(stream.join("key"))?;
    loop {
        let response = control_call(&control, &key, serde_json::json!({"action":"subscribe","id":"run-1"}))?;
        if response == "cut off\n" {
            break;
        }
        if response != "refused\n" || child.try_wait()?.is_some() {
            return Err("missing key was not reported".into());
        }
        std::thread::yield_now();
    }
    child.kill()?;
    child.wait()?;
    std::fs::remove_dir_all(folder)?;
    Ok(())
}

#[test]
fn recorded_provider_events_have_their_own_kind() -> Result<(), Box<dyn std::error::Error>> {
    for (driver, source) in [
        (Driver::Claude, include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl")),
        (Driver::Codex, include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl")),
    ] {
        let events: Vec<Value> =
            recording(source).iter().map(|line| serde_json::from_str(line)).collect::<Result<_, _>>()?;
        assert!(events.iter().any(|event| kind(driver, event) == Kind::Words));
        assert!(events.iter().any(|event| kind(driver, event) == Kind::End));
    }
    Ok(())
}

#[test]
fn provider_tool_and_refusal_events_are_distinct() {
    let cases = [
        (
            Driver::Claude,
            serde_json::json!({"type":"assistant","message":{"content":[{"type":"tool_use"}]}}),
            Kind::Tool,
        ),
        (Driver::Claude, serde_json::json!({"type":"system","subtype":"api_retry"}), Kind::Refusal),
        (
            Driver::Codex,
            serde_json::json!({"method":"item/completed","params":{"item":{"type":"mcpToolCall"}}}),
            Kind::Tool,
        ),
        (Driver::Codex, serde_json::json!({"method":"error","params":{"willRetry":true}}), Kind::Refusal),
    ];
    for (driver, event, expected) in cases {
        assert_eq!(kind(driver, &event), expected);
    }
}

#[test]
fn executable_writes_each_recording_to_its_destination() -> Result<(), Box<dyn std::error::Error>> {
    let folder = std::env::temp_dir().join(format!("message-center-{}", std::process::id()));
    std::fs::create_dir(&folder)?;
    let claude = recording(include_str!("../../../tests/Recordings/Drivers/claude-stream-json.jsonl"));
    let codex = recording(include_str!("../../../tests/Recordings/Drivers/codex-app-server.jsonl"));
    let a = folder.join("a");
    let b = folder.join("b");
    let a_out = folder.join("a.out");
    let b_out = folder.join("b.out");
    std::fs::write(&a, claude.join("\n") + "\n")?;
    std::fs::write(&b, codex.join("\n") + "\n")?;
    let status = std::process::Command::new(env!("CARGO_BIN_EXE_message-center"))
        .arg("claude")
        .arg(&a)
        .arg(&a_out)
        .arg("codex")
        .arg(&b)
        .arg(&b_out)
        .status()?;
    assert!(status.success());
    for (path, expected) in [(a_out, claude), (b_out, codex)] {
        let output = std::fs::read_to_string(path)?;
        let frames: Vec<Value> = output.lines().map(serde_json::from_str).collect::<Result<_, _>>()?;
        assert_eq!(frames.len(), expected.len());
        for (frame, original) in frames.iter().zip(expected) {
            assert_eq!(frame.get("event"), Some(&serde_json::from_str::<Value>(&original)?));
        }
    }
    std::fs::remove_dir_all(folder)?;
    Ok(())
}
