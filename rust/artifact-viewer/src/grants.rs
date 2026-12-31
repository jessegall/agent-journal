use std::io;
use std::sync::Mutex;
use std::time::Duration;

use tokio::sync::Semaphore;
use tokio::time::timeout;
use tokio_postgres::{Client, Config, NoTls, Row};

use crate::ticket::Binding;

const WAIT: Duration = Duration::from_secs(1);
const READ: &str = "SELECT * FROM artifact_viewer.read_screen($1, $2, $3, $4, $5, $6, $7, $8)";
const ASKS: &str = "SELECT artifact_viewer.asks_password($1, $2, $3, $4)";

pub struct Grants {
    config: Config,
    build: String,
    connections: Mutex<Vec<Client>>,
    readers: Semaphore,
    opens: Semaphore,
}

pub struct Grant {
    pub release: String,
    pub generation: i64,
    pub length: u64,
    pub digest: String,
    pub display: Option<String>,
}

#[derive(Clone, Copy)]
pub enum Read {
    Open,
    ConfirmOpen,
    Screen,
}

impl Grants {
    pub fn new(host: &str, database: &str, password: &str, build: String) -> Self {
        let mut config = Config::new();
        config.host(host).dbname(database).user("artifact_viewer").password(password);
        config.options("-c statement_timeout=1000 -c default_transaction_read_only=on");
        Self {
            config,
            build,
            connections: Mutex::new(Vec::new()),
            readers: Semaphore::new(4),
            opens: Semaphore::new(3),
        }
    }

    pub async fn read(&self, binding: &Binding, read: Read) -> io::Result<Option<Grant>> {
        let (_open, _reader, client) = timeout(WAIT, async {
            let open = if matches!(read, Read::Open | Read::ConfirmOpen) {
                Some(self.opens.acquire().await.map_err(unavailable)?)
            } else {
                None
            };
            let reader = self.readers.acquire().await.map_err(unavailable)?;
            let client = self.client().await?;
            Ok::<_, io::Error>((open, reader, client))
        })
        .await
        .map_err(unavailable)??;

        let bound = !matches!(read, Read::Open);
        let release = bound.then_some(binding.release.as_str());
        let generation = bound.then_some(binding.generation);
        let row = timeout(
            WAIT,
            client.query_opt(
                READ,
                &[&binding.link, &binding.origin, &binding.door, &binding.position, &release, &generation, &self.build, &binding.password],
            ),
        )
        .await
        .map_err(unavailable)?
        .map_err(unavailable)?;
        self.connections.lock().map_err(unavailable)?.push(client);
        row.map(Grant::from_row).transpose()
    }

    /// Whether the link of the binding opens only with a password, at the address it was asked at.
    pub async fn asks_password(&self, binding: &Binding) -> io::Result<bool> {
        let _open = timeout(WAIT, self.opens.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let _reader = timeout(WAIT, self.readers.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let client = timeout(WAIT, self.client()).await.map_err(unavailable)??;
        let row = timeout(WAIT, client.query_one(ASKS, &[&binding.link, &binding.origin, &binding.door, &self.build])).await.map_err(unavailable)?.map_err(unavailable)?;
        self.connections.lock().map_err(unavailable)?.push(client);
        row.try_get(0).map_err(unavailable)
    }

    async fn client(&self) -> io::Result<Client> {
        let idle = self.connections.lock().map_err(unavailable)?.pop();
        if let Some(client) = idle.filter(|client| !client.is_closed()) {
            return Ok(client);
        }

        let (client, connection) = self.config.connect(NoTls).await.map_err(unavailable)?;
        tokio::spawn(async move {
            let _ = connection.await;
        });
        Ok(client)
    }
}

impl Grant {
    fn from_row(row: Row) -> io::Result<Self> {
        let length: i64 = row.try_get("length").map_err(unavailable)?;
        Ok(Self {
            release: row.try_get("release_id").map_err(unavailable)?,
            generation: row.try_get("generation").map_err(unavailable)?,
            length: length.try_into().map_err(unavailable)?,
            digest: row.try_get("digest").map_err(unavailable)?,
            display: row.try_get("display").map_err(unavailable)?,
        })
    }
}

fn unavailable(_: impl std::fmt::Debug) -> io::Error {
    io::Error::other("grant unavailable")
}
