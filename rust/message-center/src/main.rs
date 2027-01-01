//! Reads driver event files concurrently without printing their contents.

use std::io::{self, Read, Write};
use std::net::{SocketAddr, TcpStream};
use std::os::unix::fs::OpenOptionsExt;
use tokio::io::{AsyncRead, AsyncSeekExt, AsyncWriteExt, BufReader, BufWriter};
use tokio::sync::mpsc;

#[path = "../../sources.rs"]
mod sources;

#[tokio::main(flavor = "current_thread")]
async fn main() -> io::Result<()> {
    if sources::told() {
        return Ok(());
    }

    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("serve")) {
        return serve().await;
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("up")) {
        return health();
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("send")) {
        return send().await;
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("deliver")) {
        return deliver();
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("receipt")) {
        return receipt();
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("auto")) {
        return auto().await;
    }
    if std::env::args_os().nth(1).as_deref() == Some(std::ffi::OsStr::new("record")) {
        return record().await;
    }
    let mut tasks = Vec::new();
    let mut receivers = Vec::new();
    let mut args = std::env::args_os().skip(1);
    let mut stream = 0;
    while let Some(driver) = args.next() {
        let driver = match driver.to_str() {
            Some("claude") => message_center::Driver::Claude,
            Some("codex") => message_center::Driver::Codex,
            _ => return Err(io::Error::other("unknown driver")),
        };
        let path = args.next().ok_or_else(|| io::Error::other("missing source"))?;
        let destination = args.next().ok_or_else(|| io::Error::other("missing destination"))?;
        let name = path.to_str().ok_or_else(|| io::Error::other("invalid source"))?;
        let source: Box<dyn AsyncRead + Unpin + Send> = if let Some(socket) = name.strip_prefix("unix:") {
            Box::new(tokio::net::UnixStream::connect(socket).await?)
        } else {
            Box::new(tokio::fs::File::open(path).await?)
        };
        let output = tokio::fs::OpenOptions::new().write(true).create_new(true).open(destination).await?;
        let (sender, receiver) = mpsc::channel(16);
        tasks.push(tokio::spawn(message_center::read(stream, BufReader::new(source), sender)));
        receivers.push(tokio::spawn(async move {
            let mut receiver = receiver;
            let mut output = BufWriter::new(output);
            while let Some(frame) = receiver.recv().await {
                let kind = format!("{:?}", message_center::kind(driver, &frame.event));
                let item = serde_json::json!({"kind": kind, "event": frame.event});
                let bytes = serde_json::to_vec(&item).map_err(io::Error::other)?;
                output.write_all(&bytes).await?;
                output.write_all(b"\n").await?;
            }
            output.flush().await
        }));
        stream += 1;
    }
    for task in tasks {
        task.await.map_err(|_| io::Error::other("reader stopped"))??;
    }
    for receiver in receivers {
        receiver.await.map_err(|_| io::Error::other("receiver stopped"))??;
    }
    Ok(())
}

/// Answers the local health check while the service is running.
async fn serve() -> io::Result<()> {
    let port = std::env::var("MESSAGE_CENTER_HEALTH_PORT").unwrap_or_else(|_| "54719".to_owned());
    let port = port.parse::<u16>().map_err(|_| io::ErrorKind::InvalidInput)?;
    let listener = tokio::net::TcpListener::bind(("127.0.0.1", port)).await?;
    let control = match (
        std::env::var_os("MESSAGE_CENTER_CONTROL_SOCKET"),
        std::env::var_os("MESSAGE_CENTER_CONTROL_KEY_FILE"),
    ) {
        (None, None) => None,
        (Some(path), Some(key_path)) => {
            let key: [u8; 32] = std::fs::read(key_path)?.try_into().map_err(|_| io::ErrorKind::InvalidData)?;
            Some((message_center::bind_control(std::path::Path::new(&path))?, key))
        }
        _ => return Err(io::Error::other("incomplete control configuration")),
    };
    println!("ready");
    if let Some((socket, key)) = control {
        let drivers = std::env::var_os("MESSAGE_CENTER_DRIVER_FOLDER")
            .map(std::path::PathBuf::from)
            .unwrap_or_else(|| std::path::PathBuf::from("/run/message-center/drivers"));
        let recovery = std::env::var_os("MESSAGE_CENTER_RECOVERY_FOLDER")
            .map(std::path::PathBuf::from)
            .unwrap_or_else(|| std::path::PathBuf::from("/data/streams"));
        let limit =
            |name: &str, most: usize| std::env::var(name).ok().and_then(|value| value.parse().ok()).unwrap_or(most);
        let ledger = message_center::DiskLedger::new(
            limit("MESSAGE_CENTER_SEGMENTS", message_center::TOTAL_SEGMENTS),
            limit("MESSAGE_CENTER_STREAM_SEGMENTS", message_center::STREAM_SEGMENTS),
        );
        tokio::select! {
            result = message_center::listen_control(socket, key, drivers, recovery, ledger) => result,
            result = serve_health(listener) => result,
        }
    } else {
        serve_health(listener).await
    }
}

/// Answers health checks on the already bound listener.
async fn serve_health(listener: tokio::net::TcpListener) -> io::Result<()> {
    loop {
        let (mut socket, _) = listener.accept().await?;
        tokio::spawn(async move {
            let _ = socket.write_all(b"HTTP/1.1 200 OK\r\nContent-Length: 0\r\nConnection: close\r\n\r\n").await;
        });
    }
}

/// Checks whether the local service answers.
fn health() -> io::Result<()> {
    let address: SocketAddr = "127.0.0.1:54719".parse().map_err(io::Error::other)?;
    let mut socket = TcpStream::connect_timeout(&address, std::time::Duration::from_secs(2))?;
    socket.set_read_timeout(Some(std::time::Duration::from_secs(2)))?;
    let mut response = [0; 15];
    socket.read_exact(&mut response)?;
    if &response == b"HTTP/1.1 200 OK" { Ok(()) } else { Err(io::ErrorKind::InvalidData.into()) }
}

/// Sends each recovery stream to its own local receiver.
async fn send() -> io::Result<()> {
    let mut args = std::env::args_os().skip(2);
    let mut pairs = Vec::new();
    while let Some(folder) = args.next() {
        let socket = args.next().ok_or_else(|| io::Error::other("missing socket"))?;
        if pairs.len() >= 40 {
            return Err(io::Error::other("too many streams"));
        }
        pairs.push((std::path::PathBuf::from(folder), std::path::PathBuf::from(socket)));
    }
    if pairs.is_empty() {
        return Err(io::Error::other("missing folder"));
    }
    let tasks: Vec<_> = pairs
        .into_iter()
        .map(|(folder, socket)| {
            tokio::task::spawn_blocking(move || {
                let position = confirmed(&folder)?;
                let mut output = std::os::unix::net::UnixStream::connect(socket)?;
                visit(&folder, |frame| {
                    if frame.position > position {
                        let value = serde_json::json!({"position": frame.position, "event": frame.event});
                        serde_json::to_writer(&mut output, &value).map_err(io::Error::other)?;
                        output.write_all(b"\n")?;
                    }
                    Ok(())
                })
            })
        })
        .collect();
    let mut failure = None;
    for task in tasks {
        if task.await.map_err(|_| io::Error::other("receiver stopped"))?.is_err() {
            failure = Some(io::Error::other("delivery interrupted"));
        }
    }
    failure.map_or(Ok(()), Err)
}

/// Records a file from its last sealed position into a fresh recovery segment.
async fn record() -> io::Result<()> {
    record_with(std::env::args_os().skip(2)).await
}

/// Records each source using the supplied key and segment paths.
async fn record_with(mut args: impl Iterator<Item = std::ffi::OsString>) -> io::Result<()> {
    let key_path = args.next().ok_or_else(|| io::Error::other("missing key"))?;
    let key = message_center::RecoveryKey::load(std::path::Path::new(&key_path))?;
    let mut streams = Vec::new();
    while let Some(source) = args.next() {
        let previous = args.next().ok_or_else(|| io::Error::other("missing previous segment"))?;
        let next = args.next().ok_or_else(|| io::Error::other("missing new segment"))?;
        let stream = streams.len() as u64;
        let next = std::path::Path::new(&next);
        let (mut records, position) =
            if let Some(position) = previous.to_str().and_then(|value| value.strip_prefix('@')) {
                let position = position.parse::<u64>().map_err(|_| io::ErrorKind::InvalidData)?;
                (message_center::RecordFile::create(next, &key)?, position)
            } else if previous == "-" {
                (message_center::RecordFile::create(next, &key)?, 0)
            } else {
                message_center::RecordFile::continue_after_cutoff(std::path::Path::new(&previous), next, &key, stream)?
            };
        let mut file = tokio::fs::File::open(source).await?;
        file.seek(std::io::SeekFrom::Start(position)).await?;
        let (sender, mut receiver) = mpsc::channel(1);
        let reader = tokio::spawn(message_center::read_from(stream, position, BufReader::new(file), sender));
        let writer = tokio::task::spawn_blocking(move || -> io::Result<()> {
            while let Some(frame) = receiver.blocking_recv() {
                records.append_frame(&frame)?;
            }
            Ok(())
        });
        streams.push((reader, writer));
    }
    let mut failure = None;
    for (reader, writer) in streams {
        if reader.await.map_err(|_| io::Error::other("reader stopped"))?.is_err() {
            failure = Some(io::Error::other("stream interrupted"));
        }
        if writer.await.map_err(|_| io::Error::other("writer stopped"))?.is_err() {
            failure = Some(io::Error::other("recording interrupted"));
        }
    }
    failure.map_or(Ok(()), Err)
}

/// Finds the last segment in one private folder and records the source after it.
async fn auto() -> io::Result<()> {
    let mut args = std::env::args_os().skip(2);
    let mut starts = Vec::new();
    let mut folders = std::collections::HashSet::new();
    while let Some(folder) = args.next() {
        let source = args.next().ok_or_else(|| io::Error::other("missing source"))?;
        if starts.len() >= 40 {
            return Err(io::Error::other("too many streams"));
        }
        let folder = std::path::PathBuf::from(folder);
        if !folders.insert(folder.clone()) {
            return Err(io::Error::other("duplicate folder"));
        }
        starts.push((folder, source));
    }
    if starts.is_empty() {
        return Err(io::Error::other("missing folder"));
    }
    let streams: Vec<_> = starts.into_iter().map(|(folder, source)| tokio::spawn(auto_one(folder, source))).collect();
    let mut failure = None;
    for stream in streams {
        if stream.await.map_err(|_| io::Error::other("stream stopped"))?.is_err() {
            failure = Some(io::Error::other("stream interrupted"));
        }
    }
    failure.map_or(Ok(()), Err)
}

/// Records one source using a private recovery folder.
async fn auto_one(folder: std::path::PathBuf, source: std::ffi::OsString) -> io::Result<()> {
    let key_path = folder.join("key");
    match std::fs::create_dir(&folder) {
        Ok(()) => {
            message_center::RecoveryKey::create(&key_path)?;
        }
        Err(error) if error.kind() == io::ErrorKind::AlreadyExists => {}
        Err(error) => return Err(error),
    }
    let key = message_center::RecoveryKey::load(&key_path)?;
    let mut segments = Vec::new();
    for entry in std::fs::read_dir(&folder)? {
        let entry = entry?;
        let name = entry.file_name();
        let name = name.to_str().ok_or(io::ErrorKind::InvalidData)?;
        if name == "key" || name == "receipt" {
            continue;
        }
        let number = name.strip_prefix("segment-").ok_or(io::ErrorKind::InvalidData)?;
        if number.len() != 16 {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let number = u64::from_str_radix(number, 16).map_err(|_| io::ErrorKind::InvalidData)?;
        segments.push(number);
        if segments.len() > 500 {
            return Err(io::ErrorKind::InvalidData.into());
        }
    }
    segments.sort_unstable();
    for (index, number) in segments.iter().enumerate() {
        if *number != index as u64 {
            return Err(io::ErrorKind::InvalidData.into());
        }
    }
    let next_number = match segments.last() {
        Some(value) => value.checked_add(1).ok_or(io::ErrorKind::InvalidData)?,
        None => 0,
    };
    let mut position = 0;
    for number in &segments {
        let path = folder.join(format!("segment-{number:016x}"));
        let mut records = message_center::RecordFile::open(&path, &key)?;
        loop {
            match records.next_frame() {
                Ok(Some(frame)) if frame.stream == 0 && frame.position > position => position = frame.position,
                Ok(None) => break,
                Err(error)
                    if position > 0
                        && matches!(error.kind(), io::ErrorKind::UnexpectedEof | io::ErrorKind::InvalidData) =>
                {
                    break;
                }
                Err(error) => return Err(error),
                _ => return Err(io::ErrorKind::InvalidData.into()),
            }
        }
    }
    let previous = std::ffi::OsString::from(format!("@{position}"));
    let next = folder.join(format!("segment-{next_number:016x}"));
    record_with([key_path.into_os_string(), source, previous, next.into_os_string()].into_iter()).await
}

/// Visits authenticated frames in a private recovery folder in order.
fn visit(folder: &std::path::Path, mut take: impl FnMut(message_center::Frame) -> io::Result<()>) -> io::Result<()> {
    let key = message_center::RecoveryKey::load(&folder.join("key"))?;
    let mut segments = Vec::new();
    for entry in std::fs::read_dir(folder)? {
        let entry = entry?;
        let name = entry.file_name();
        let name = name.to_str().ok_or(io::ErrorKind::InvalidData)?;
        if name == "key" || name == "receipt" {
            continue;
        }
        let number = name.strip_prefix("segment-").ok_or(io::ErrorKind::InvalidData)?;
        if number.len() != 16 {
            return Err(io::ErrorKind::InvalidData.into());
        }
        segments.push(u64::from_str_radix(number, 16).map_err(|_| io::ErrorKind::InvalidData)?);
        if segments.len() > 500 {
            return Err(io::ErrorKind::InvalidData.into());
        }
    }
    segments.sort_unstable();
    let mut position = 0;
    for (index, number) in segments.iter().enumerate() {
        if *number != index as u64 {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut records = message_center::RecordFile::open(&folder.join(format!("segment-{number:016x}")), &key)?;
        loop {
            match records.next_frame() {
                Ok(Some(frame)) if frame.stream == 0 && frame.position > position => {
                    position = frame.position;
                    take(frame)?;
                }
                Ok(None) => break,
                Err(error)
                    if position > 0
                        && matches!(error.kind(), io::ErrorKind::UnexpectedEof | io::ErrorKind::InvalidData) =>
                {
                    break;
                }
                Err(error) => return Err(error),
                _ => return Err(io::ErrorKind::InvalidData.into()),
            }
        }
    }
    Ok(())
}

/// Reads the last position confirmed by the receiver.
fn confirmed(folder: &std::path::Path) -> io::Result<u64> {
    match std::fs::read(folder.join("receipt")) {
        Ok(bytes) => {
            let bytes: [u8; 8] = bytes.try_into().map_err(|_| io::ErrorKind::InvalidData)?;
            Ok(u64::from_be_bytes(bytes))
        }
        Err(error) if error.kind() == io::ErrorKind::NotFound => Ok(0),
        Err(error) => Err(error),
    }
}

/// Delivers frames beyond the receiver's last confirmed position.
fn deliver() -> io::Result<()> {
    let mut args = std::env::args_os().skip(2);
    let folder = std::path::PathBuf::from(args.next().ok_or_else(|| io::Error::other("missing folder"))?);
    let destination = args.next().ok_or_else(|| io::Error::other("missing destination"))?;
    if args.next().is_some() {
        return Err(io::Error::other("unexpected argument"));
    }
    let position = confirmed(&folder)?;
    let mut output = std::fs::OpenOptions::new().write(true).create_new(true).mode(0o600).open(destination)?;
    visit(&folder, |frame| {
        if frame.position > position {
            let value = serde_json::json!({"position": frame.position, "event": frame.event});
            serde_json::to_writer(&mut output, &value).map_err(io::Error::other)?;
            output.write_all(b"\n")?;
        }
        Ok(())
    })?;
    output.sync_all()
}

/// Stores a receiver's confirmed frame position.
fn receipt() -> io::Result<()> {
    let mut args = std::env::args().skip(2);
    let folder = std::path::PathBuf::from(args.next().ok_or_else(|| io::Error::other("missing folder"))?);
    let position = args
        .next()
        .ok_or_else(|| io::Error::other("missing position"))?
        .parse::<u64>()
        .map_err(|_| io::ErrorKind::InvalidData)?;
    if args.next().is_some() || position < confirmed(&folder)? {
        return Err(io::ErrorKind::InvalidData.into());
    }
    let mut found = position == 0;
    visit(&folder, |frame| {
        found |= frame.position == position;
        Ok(())
    })?;
    if !found {
        return Err(io::ErrorKind::InvalidData.into());
    }
    let temporary = folder.join("receipt.new");
    let mut file = std::fs::OpenOptions::new().write(true).create_new(true).mode(0o600).open(&temporary)?;
    file.write_all(&position.to_be_bytes())?;
    file.sync_all()?;
    std::fs::rename(temporary, folder.join("receipt"))?;
    std::fs::File::open(folder)?.sync_all()
}
