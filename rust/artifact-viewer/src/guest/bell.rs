//! Hears that something changed. A ring carries an opaque id and nothing else: whoever it wakes reads the database.

use std::future::poll_fn;
use std::time::Duration;

use tokio::sync::broadcast::error::RecvError;
use tokio::sync::broadcast::{Receiver, Sender, channel};
use tokio_postgres::{AsyncMessage, Config, NoTls};

const CHANNEL: &str = "LISTEN guest_chat";

#[derive(Clone)]
pub struct Bell {
    rings: Sender<String>,
}

impl Bell {
    pub fn new() -> Self {
        Self { rings: channel(64).0 }
    }

    pub fn hear(&self) -> Receiver<String> {
        self.rings.subscribe()
    }

    /// Listens for as long as the program runs, and again after the database was away.
    pub async fn listen(self, config: Config) {
        loop {
            if let Ok((client, mut connection)) = config.connect(NoTls).await {
                let rings = self.rings.clone();
                let heard = tokio::spawn(async move {
                    while let Some(Ok(message)) = poll_fn(|context| connection.poll_message(context)).await {
                        if let AsyncMessage::Notification(notice) = message {
                            // Nobody may be waiting for it.
                            let _ = rings.send(notice.payload().to_owned());
                        }
                    }
                });
                if client.batch_execute(CHANNEL).await.is_ok() {
                    let _ = heard.await;
                } else {
                    heard.abort();
                }
            }
            tokio::time::sleep(Duration::from_secs(1)).await;
        }
    }
}

/// Returns at a ring of the id, or one that may have been missed.
pub async fn rung(rings: &mut Receiver<String>, id: &str) {
    loop {
        match rings.recv().await {
            Ok(heard) if heard != id => {}
            Ok(_) | Err(RecvError::Lagged(_)) => return,
            Err(RecvError::Closed) => std::future::pending().await,
        }
    }
}
