//! The connections of one login of the database, kept between calls.

use std::io;
use std::sync::Mutex;

use tokio_postgres::{Client, Config, NoTls};

/// Connections of one login, made when one is needed and none is idle.
pub struct Connections {
    config: Config,
    idle: Mutex<Vec<Client>>,
}

impl Connections {
    /// The connections of the user, each with the options of the database given to it.
    pub fn new(host: &str, database: &str, user: &str, password: &str, options: &str) -> Self {
        let mut config = Config::new();
        config.host(host).dbname(database).user(user).password(password).options(options);
        Self { config, idle: Mutex::new(Vec::new()) }
    }

    /// How these connections are made.
    pub fn config(&self) -> &Config {
        &self.config
    }

    /// An idle connection, or a new one.
    pub async fn take(&self) -> io::Result<Client> {
        let idle = self.idle.lock().map_err(unavailable)?.pop();
        if let Some(client) = idle.filter(|client| !client.is_closed()) {
            return Ok(client);
        }

        let (client, connection) = self.config.connect(NoTls).await.map_err(unavailable)?;
        tokio::spawn(async move {
            let _ = connection.await;
        });
        Ok(client)
    }

    /// Keeps the connection for the next call.
    pub fn give_back(&self, client: Client) -> io::Result<()> {
        self.idle.lock().map_err(unavailable)?.push(client);
        Ok(())
    }
}

/// Every fault of the database reads the same, so none of it reaches a visitor or a log.
pub fn unavailable(_: impl std::fmt::Debug) -> io::Error {
    io::Error::other("database unavailable")
}
