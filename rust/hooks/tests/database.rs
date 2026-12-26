//! What the program counts on when it talks to Postgres. These need one, where the settings `DB_HOST` and the others of
//! the journal say:
//! `cargo test -p hooks -- --include-ignored`.

#![allow(clippy::unwrap_used)]

mod common;

use std::time::Duration;

use laravel::{Application, db};
use tokio::sync::mpsc;
use tokio_postgres::{AsyncMessage, NoTls};

/// How long a signal may take to arrive, far longer than it needs.
const PATIENCE: Duration = Duration::from_secs(5);

/// Opens a connection of its own that hears the signals of the channel; the framework reads none on those it keeps.
async fn signals_of(channel: &str) -> mpsc::UnboundedReceiver<String> {
    let (client, mut connection) = tokio_postgres::Config::new()
        .host(common::setting("DB_HOST"))
        .dbname(common::setting("DB_DATABASE"))
        .user(common::setting("DB_USERNAME"))
        .password(common::setting("DB_PASSWORD"))
        .connect(NoTls)
        .await
        .unwrap();
    let (heard, signals) = mpsc::unbounded_channel();

    tokio::spawn(async move {
        while let Some(Ok(message)) = std::future::poll_fn(|context| connection.poll_message(context)).await {
            if let AsyncMessage::Notification(signal) = message {
                heard.send(signal.payload().to_owned()).unwrap();
            }
        }
    });

    client.batch_execute(&format!("LISTEN {channel}")).await.unwrap();
    // The connection ends with its client, so that has to live as long as somebody listens.
    std::mem::forget(client);

    signals
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_signal_arrives_once_its_change_is_saved(_app: Application) -> laravel::Result<()> {
    let mut signals = signals_of("trial_saved").await;

    db::transaction(async |tx| {
        db::query!(tx, "SELECT pg_notify('trial_saved', 'card of agent 1')").statement().await?;
        tokio::time::sleep(Duration::from_millis(100)).await;
        assert!(signals.try_recv().is_err());

        Ok(())
    })
    .await?;

    assert_eq!(tokio::time::timeout(PATIENCE, signals.recv()).await.unwrap().unwrap(), "card of agent 1");

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_change_that_is_undone_gives_no_signal(_app: Application) -> laravel::Result<()> {
    let mut signals = signals_of("trial_undone").await;

    let undone: laravel::Result<()> = db::transaction(async |tx| {
        db::query!(tx, "SELECT pg_notify('trial_undone', 'lost')").statement().await?;

        Err(laravel::Error::msg("on purpose"))
    })
    .await;

    db::query!("SELECT pg_notify('trial_undone', 'kept')").statement().await?;

    assert!(undone.is_err());
    assert_eq!(tokio::time::timeout(PATIENCE, signals.recv()).await.unwrap().unwrap(), "kept");

    Ok(())
}
