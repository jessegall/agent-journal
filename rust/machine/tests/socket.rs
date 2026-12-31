//! A first meeting and stop across TLS, WebSocket, raw-key TLS and HTTP/2 on real sockets.

#![allow(clippy::unwrap_used, clippy::expect_used)]

mod common;

#[path = "common/socket.rs"]
mod socket;

use std::sync::Arc;
use std::time::Duration;

use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use common::{MACHINE, MEETING, NOW, Signer, place};
use connections::{Connections, Hub, Secrets};
use journal_machine::{Allowed, Calls, Clock, Enrolling, Folder, Keeper, MachineKey, SocketTransport, Transport};
use laravel::testing::MakesHttpRequests as _;
use serde_json::json;
use socket::{Reports, front_key, journal_key, next_report, proxy};
use tokio::net::TcpListener;
use tokio::sync::{mpsc, oneshot};
use tokio::time::timeout;
use wire::Digest;

const CODE: &str = "4k2m-9xq7";

#[tokio::test]
async fn a_machine_with_the_outer_pin_enrolls_keeps_the_yes_and_reports_its_stop() {
    let path = place();
    let (tls, pin) = front_key(&path);
    let (pem, journal_digest) = journal_key();
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let hub = Arc::new(Hub::default());
    let (send, mut reports) = mpsc::unbounded_channel();
    let service = Connections::new(hub.clone(), Reports(send));
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let service_task = tokio::spawn(connections::listen(listener, service, std::sync::Arc::default()));
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let front = listener.local_addr().unwrap();
    let proxy_task = tokio::spawn(proxy(listener, tls, address));
    let folder = Folder::open(path.join("machine")).unwrap();
    let mut journal = common::journal(&signer);
    journal.address = format!("wss://{front}/connect");
    journal.journal_key = journal_digest;
    journal.pin = Some(format!("sha256//{}", STANDARD.encode([0_u8; 32])));
    let initial = json!({
        "revision": 1, "doors": { "network": true }, "machines": [], "journal_key": pem,
        "lines": [{ "meeting": MEETING, "code": Digest::of(CODE.as_bytes()).as_str(), "until": NOW }]
    });
    assert!(hub.take(serde_json::from_value(initial).unwrap()));

    let mut refused = SocketTransport::new(&journal, key.clone());
    assert!(refused.open().await.is_err());
    assert!(reports.try_recv().is_err());

    journal.pin = Some(pin);
    let mut machine = SocketTransport::new(&journal, key.clone());
    let mut calls = machine.open().await.unwrap();
    let mut keeper = Keeper::new(folder, journal, key.clone(), Allowed::default(), Clock { built_at: 1 }, NOW).unwrap();
    let (asked, _) = oneshot::channel();
    keeper.enroll_with(Enrolling { code: CODE.to_owned(), name: "Socket machine".to_owned(), asked: Some(asked) });
    let (stop, mut stopping) = oneshot::channel::<()>();
    let machine_task = tokio::spawn(async move {
        loop {
            tokio::select! {
                call = calls.next() => match call {
                    Some(call) => keeper.take(call, NOW),
                    None => break,
                },
                _ = &mut stopping => {
                    calls.close().await;

                    break;
                }
            }
        }

        keeper.has_yes()
    });

    let enrolled = next_report(&mut reports, "enrolled").await;
    assert_eq!(enrolled.get("key").unwrap(), key.digest().as_str());
    assert_eq!(enrolled.get("meeting").unwrap(), MEETING);

    let known = json!({
        "revision": 2, "doors": { "network": true }, "lines": [],
        "machines": [{ "id": MACHINE, "key": key.digest().as_str(), "events_from": 1, "is_online": false }]
    });
    assert!(hub.take(serde_json::from_value(known).unwrap()));
    assert_eq!(next_report(&mut reports, "connected").await.get("machine").unwrap(), MACHINE);

    std::fs::write(path.join("to-service"), "trial").unwrap();
    let app =
        connections::configure(hub, Secrets::in_folder(path.clone())).for_testing(env!("CARGO_MANIFEST_DIR")).create();
    let signed = String::from_utf8(signer.yes(&key.digest(), MEETING, NOW)).unwrap();
    app.put(format!("/machines/{MACHINE}/yes"))
        .header("authorization", "Bearer trial")
        .header("content-type", "application/octet-stream")
        .body(signed)
        .await
        .assert_status(200);
    assert_eq!(next_report(&mut reports, "event").await.pointer("/event/number").unwrap(), 1);
    stop.send(()).unwrap();
    assert!(machine_task.await.unwrap());
    // The clock is paused only once the real sockets have handled the close.
    tokio::time::pause();
    let gone = timeout(Duration::from_secs(130), async {
        while let Some(report) = reports.recv().await {
            if report.get("type") == Some(&json!("gone")) {
                return Some(report);
            }
        }

        None
    })
    .await
    .unwrap()
    .unwrap();
    assert_eq!(gone.get("machine").unwrap(), MACHINE);
    proxy_task.abort();
    service_task.abort();
    std::fs::remove_dir_all(path).unwrap();
}
