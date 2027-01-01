use std::io;
use std::time::Duration;

use tokio::sync::Semaphore;
use tokio::time::timeout;
use tokio_postgres::Row;

use artifact_viewer::database::{Connections, unavailable};

use crate::ticket::Binding;

const WAIT: Duration = Duration::from_secs(1);
/// Asks for a link among the artifacts and among the shared pages at once; the first column says which gave it.
const READ: &str = "SELECT false AS shared, * FROM artifact_viewer.read_screen($1, $2, $3, $4, $5, $6, $7, $8) \
    UNION ALL SELECT true, * FROM artifact_viewer.read_copy($1, $2, $3, $4, $5, $6, $7, $8)";
const ASKS: &str = "SELECT artifact_viewer.asks_password($1, $2, $3, $4) \
    OR artifact_viewer.asks_copy_password($1, $2, $3, $4)";
const ADD: &str = "SELECT artifact_viewer.add_comment($1, $2, $3, $4, $5, $6, $7, $8, $9, $10)";
const READ_PREVIEW: &str = "SELECT false AS shared, * FROM artifact_viewer.read_preview($1, $2, $3, $4, $5, $6)";
const PLAY: &str = "SELECT false AS shared, * FROM artifact_viewer.read_play($1, $2, $3, $4, $5, $6)";
const PLAY_PREVIEW: &str = "SELECT false AS shared, * FROM artifact_viewer.read_play_preview($1, $2, $3, $4, $5)";
const NOTE_PREVIEW: &str = "SELECT artifact_viewer.note_preview($1, $2, $3, $4, $5)";

pub struct Grants {
    connections: Connections,
    build: String,
    readers: Semaphore,
    opens: Semaphore,
}

pub struct Grant {
    /// Whether it is the copy of a shared page rather than the release of an artifact.
    pub shared: bool,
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
    Play,
}

impl Grants {
    pub fn new(host: &str, database: &str, password: &str, build: String) -> Self {
        let options = "-c statement_timeout=1000 -c default_transaction_read_only=on";
        Self {
            connections: Connections::new(host, database, "artifact_viewer", password, options),
            build,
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
            let client = self.connections.take().await?;
            Ok::<_, io::Error>((open, reader, client))
        })
        .await
        .map_err(unavailable)??;

        let bound = !matches!(read, Read::Open);
        let release = bound.then_some(binding.release.as_str());
        let generation = bound.then_some(binding.generation);
        let rows = timeout(WAIT, async {
            let Binding { link, origin, door, position, password, .. } = binding;
            let build = &self.build;
            match (binding.preview, read) {
                (false, Read::Play) => client.query(PLAY, &[link, origin, door, &release, &generation, build]).await,
                (true, Read::Play) => client.query(PLAY_PREVIEW, &[link, origin, door, &release, build]).await,
                (true, _) => client.query(READ_PREVIEW, &[link, origin, door, position, &release, build]).await,
                (false, _) => {
                    client.query(READ, &[link, origin, door, position, &release, &generation, build, password]).await
                }
            }
        })
        .await
        .map_err(unavailable)?
        .map_err(unavailable)?;
        self.connections.give_back(client)?;
        only(rows).map(Grant::from_row).transpose()
    }

    /// Whether the link of the binding opens only with a password, at the address it was asked at.
    pub async fn asks_password(&self, binding: &Binding) -> io::Result<bool> {
        let _open = timeout(WAIT, self.opens.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let _reader = timeout(WAIT, self.readers.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let client = timeout(WAIT, self.connections.take()).await.map_err(unavailable)??;
        let row = timeout(WAIT, client.query_one(ASKS, &[&binding.link, &binding.origin, &binding.door, &self.build]))
            .await
            .map_err(unavailable)?
            .map_err(unavailable)?;
        self.connections.give_back(client)?;
        row.try_get(0).map_err(unavailable)
    }

    /// Notes on the copy of a preview that its playing file was sent, the other write the viewer makes.
    pub async fn note_preview(&self, binding: &Binding) -> io::Result<bool> {
        let _open = timeout(WAIT, self.opens.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let _reader = timeout(WAIT, self.readers.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let mut client = timeout(WAIT, self.connections.take()).await.map_err(unavailable)??;
        let noted = timeout(WAIT, async {
            let writing = client.build_transaction().read_only(false).start().await?;
            let row = writing
                .query_one(
                    NOTE_PREVIEW,
                    &[&binding.link, &binding.origin, &binding.door, &binding.release, &self.build],
                )
                .await?;
            let noted: bool = row.try_get(0)?;
            writing.commit().await?;
            Ok::<_, tokio_postgres::Error>(noted)
        })
        .await
        .map_err(unavailable)?
        .map_err(unavailable)?;
        self.connections.give_back(client)?;
        Ok(noted)
    }

    /// Adds one comment to the link of the binding, the one write the viewer makes; false when it takes none.
    pub async fn add_comment(&self, binding: &Binding, id: &str, name: &str, words: &str) -> io::Result<bool> {
        let _open = timeout(WAIT, self.opens.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let _reader = timeout(WAIT, self.readers.acquire()).await.map_err(unavailable)?.map_err(unavailable)?;
        let mut client = timeout(WAIT, self.connections.take()).await.map_err(unavailable)??;
        let added = timeout(WAIT, async {
            let writing = client.build_transaction().read_only(false).start().await?;
            let row = writing
                .query_one(
                    ADD,
                    &[
                        &binding.link,
                        &binding.origin,
                        &binding.door,
                        &binding.release,
                        &binding.generation,
                        &self.build,
                        &binding.password,
                        &id,
                        &name,
                        &words,
                    ],
                )
                .await?;
            let added: bool = row.try_get(0)?;
            writing.commit().await?;
            Ok::<_, tokio_postgres::Error>(added)
        })
        .await
        .map_err(unavailable)?
        .map_err(unavailable)?;
        self.connections.give_back(client)?;
        Ok(added)
    }
}

impl Grant {
    fn from_row(row: Row) -> io::Result<Self> {
        let length: i64 = row.try_get("length").map_err(unavailable)?;
        Ok(Self {
            shared: row.try_get("shared").map_err(unavailable)?,
            release: row.try_get("release_id").map_err(unavailable)?,
            generation: row.try_get("generation").map_err(unavailable)?,
            length: length.try_into().map_err(unavailable)?,
            digest: row.try_get("digest").map_err(unavailable)?,
            display: row.try_get("display").map_err(unavailable)?,
        })
    }
}

/// The one answer; none when a link's secret stands for two, as then neither is certain.
fn only<T>(mut rows: Vec<T>) -> Option<T> {
    let first = rows.pop();
    first.filter(|_| rows.is_empty())
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn a_secret_that_stands_for_two_links_opens_neither() {
        assert_eq!(only(Vec::<u8>::new()), None);
        assert_eq!(only(vec![1]), Some(1));
        assert_eq!(only(vec![1, 2]), None);
    }
}
