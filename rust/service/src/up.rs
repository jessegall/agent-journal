//! The question of Docker whether the program answers.

use laravel::config::Section;
use laravel::config::server::Server;
use laravel::console::clap;
use laravel::http::client;

/// Asks the running program whether it answers, and fails when it does not.
#[derive(clap::Parser)]
#[command(name = "up")]
pub struct Up {}

#[laravel::console::command]
impl Up {
    async fn handle(self, server: Section<Server>) -> laravel::Result<()> {
        client::get(format!("http://127.0.0.1:{}/up", server.port)).ensure_successful().await?;

        Ok(())
    }
}
