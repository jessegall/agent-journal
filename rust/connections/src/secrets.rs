//! The two secrets by which PHP and the service know each other. The app writes them anew at each of its starts, so
//! they are read from their files each time.

use std::path::PathBuf;

use aws_lc_rs::constant_time::verify_slices_are_equal;

/// The folder that holds both.
#[derive(Clone)]
pub struct Secrets {
    folder: PathBuf,
}

impl Secrets {
    /// The secrets in this folder.
    pub fn in_folder(folder: impl Into<PathBuf>) -> Self {
        Self { folder: folder.into() }
    }

    /// Whether this is the secret PHP shows when it asks. Nothing matches while there is none.
    pub(crate) async fn is_of_php(&self, shown: &str) -> bool {
        self.read("to-service")
            .await
            .is_some_and(|secret| verify_slices_are_equal(secret.as_bytes(), shown.as_bytes()).is_ok())
    }

    /// The secret this service shows PHP; none until the app wrote it.
    pub(crate) async fn for_php(&self) -> Option<String> {
        self.read("to-journal").await
    }

    /// Whether both are there.
    pub(crate) async fn are_there(&self) -> bool {
        self.read("to-service").await.is_some() && self.for_php().await.is_some()
    }

    async fn read(&self, name: &str) -> Option<String> {
        let secret = tokio::fs::read_to_string(self.folder.join(name)).await.ok()?;

        Some(secret.trim().to_owned()).filter(|secret| !secret.is_empty())
    }
}
