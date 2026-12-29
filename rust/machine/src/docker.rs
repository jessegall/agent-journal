//! Whether Docker can be used, asked at its socket. Its own stream of events tells when it stops.

use std::io;
use std::path::PathBuf;
use std::time::Duration;

use tokio::io::{AsyncReadExt, AsyncWriteExt};
use tokio::net::UnixStream;
use tokio::sync::mpsc;
use wire::Docker;

/// How long Docker has to answer.
const PATIENCE: Duration = Duration::from_secs(5);

/// How long until it is looked again after Docker was off.
const LOOK_AGAIN: Duration = Duration::from_secs(10);

/// Where Docker listens; none when the machine has none.
#[derive(Clone, Debug)]
pub struct DockerAt(pub Option<PathBuf>);

impl DockerAt {
    /// How Docker is now.
    pub async fn state(&self) -> Docker {
        if self.0.is_none() {
            return Docker::Missing;
        }

        match tokio::time::timeout(PATIENCE, self.ping()).await {
            Ok(Ok(true)) => Docker::On,
            _ => Docker::Off,
        }
    }

    async fn ping(&self) -> io::Result<bool> {
        let mut stream = self.ask("/_ping").await?;
        let mut status = [0_u8; 12];

        stream.read_exact(&mut status).await?;

        Ok(status.ends_with(b" 200"))
    }

    /// Returns once the stream of events ends, which it does when Docker stops.
    async fn follow(&self) -> io::Result<()> {
        let mut stream = self.ask("/events").await?;
        let mut passed = [0_u8; 1024];

        while stream.read(&mut passed).await? > 0 {}

        Ok(())
    }

    async fn ask(&self, path: &str) -> io::Result<UnixStream> {
        let socket = self.0.as_ref().ok_or_else(|| io::Error::from(io::ErrorKind::NotFound))?;
        let mut stream = UnixStream::connect(socket).await?;

        stream
            .write_all(format!("GET {path} HTTP/1.1\r\nHost: docker\r\nConnection: close\r\n\r\n").as_bytes())
            .await?;

        Ok(stream)
    }
}

/// Tells how Docker is, now and each time it starts or stops. Never ends while Docker is installed.
pub async fn watch_docker(docker: DockerAt, told: mpsc::Sender<Docker>) {
    loop {
        let state = docker.state().await;

        if told.send(state).await.is_err() || state == Docker::Missing {
            return;
        }

        if state == Docker::On {
            docker.follow().await.ok();

            if told.send(docker.state().await).await.is_err() {
                return;
            }
        }

        tokio::time::sleep(LOOK_AGAIN).await;
    }
}
