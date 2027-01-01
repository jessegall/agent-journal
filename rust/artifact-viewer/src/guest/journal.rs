//! What the guest program asks of the database. It calls its own functions and reads no table.

use std::io;
use std::time::Duration;

use artifact_viewer::database::{Connections, unavailable};
use tokio::sync::Semaphore;
use tokio::time::timeout;
use tokio_postgres::Row;
use tokio_postgres::types::ToSql;

const WAIT: Duration = Duration::from_secs(2);

/// The login of this program in the database.
pub const USER: &str = "guest_chat";

pub struct Journal {
    pub connections: Connections,
    calls: Semaphore,
    /// The number of this program, which the journal leases links to.
    pub build: String,
}

/// Where a visit stands, as a watch reads it.
pub struct Watched {
    pub state: String,
    pub visit: Option<String>,
    pub view: i64,
    pub role: Option<String>,
    pub ends: Option<String>,
    pub joined: Option<String>,
    pub seconds: i64,
    pub agent: Option<String>,
    pub working: bool,
}

pub struct Line {
    pub position: i64,
    pub sent: String,
    pub name: String,
    pub text: String,
}

impl Journal {
    pub fn new(host: &str, database: &str, password: &str, build: String) -> Self {
        let options = "-c statement_timeout=1500";
        Self { connections: Connections::new(host, database, USER, password, options), calls: Semaphore::new(5), build }
    }

    /// The rows of one call, on a connection of its own while it runs.
    pub async fn call(&self, query: &str, values: &[&(dyn ToSql + Sync)]) -> io::Result<Vec<Row>> {
        let (_call, client) = timeout(WAIT, async {
            let call = self.calls.acquire().await.map_err(unavailable)?;
            Ok::<_, io::Error>((call, self.connections.take().await?))
        })
        .await
        .map_err(unavailable)??;
        let rows = timeout(WAIT, client.query(query, values)).await.map_err(unavailable)?.map_err(unavailable)?;
        self.connections.give_back(client)?;
        Ok(rows)
    }

    pub fn watched(row: &Row) -> io::Result<Watched> {
        Ok(Watched {
            state: row.try_get("state").map_err(unavailable)?,
            visit: row.try_get("visit").map_err(unavailable)?,
            view: row.try_get::<_, Option<i64>>("view").map_err(unavailable)?.unwrap_or_default(),
            role: row.try_get("role").map_err(unavailable)?,
            ends: row.try_get("ends").map_err(unavailable)?,
            joined: row.try_get("joined").map_err(unavailable)?,
            seconds: row.try_get::<_, Option<i64>>("seconds").map_err(unavailable)?.unwrap_or_default(),
            agent: row.try_get("agent").map_err(unavailable)?,
            working: row.try_get::<_, Option<bool>>("working").map_err(unavailable)?.unwrap_or_default(),
        })
    }

    pub fn line(row: &Row) -> io::Result<Line> {
        Ok(Line {
            position: row.try_get("position").map_err(unavailable)?,
            sent: row.try_get("sent").map_err(unavailable)?,
            name: row.try_get("name").map_err(unavailable)?,
            text: row.try_get("body").map_err(unavailable)?,
        })
    }
}
