//! The program as the tests run it. Each file of tests uses a part of this.

#![allow(dead_code, clippy::unwrap_used)]

pub mod agent;

use laravel::Application;
use laravel::config::database::{ConnectionConfig, Database, PostgresOptions, Source};

/// The settings that say where the Postgres of the trial is, as the journal gives them.
const DATABASE_SETTINGS: [&str; 3] = ["DB_HOST", "DB_PORT", "DB_DATABASE"];

/// The key of the trial, with which PHP made the tables and the user of the program.
const APP_KEY: &str = "base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=";

/// The connection of the trial itself, which may do what PHP may.
pub const PHP: &str = "php";

/// The whole program, with a key of its own and nothing of the machine it runs on.
pub fn create() -> Application {
    hooks::configure().for_testing(env!("CARGO_MANIFEST_DIR")).create()
}

/// The program at the Postgres of the trial.
pub fn at_postgres() -> Application {
    let settings = DATABASE_SETTINGS.map(|name| (name, setting(name)));
    let settings = settings.iter().map(|(name, value)| (*name, value.as_str()));

    hooks::configure()
        .with_config(|config, env| {
            hooks::databases::connect(config, env);
            config.section_mut::<Database>().add_connection(PHP, as_php());
        })
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .with_envs(settings.chain([("APP_KEY", APP_KEY)]))
        .create()
}

/// The way PHP reaches the Postgres of the trial.
fn as_php() -> ConnectionConfig {
    let mut options = PostgresOptions::default();

    options.host = setting("DB_HOST");
    options.database = Some(setting("DB_DATABASE"));
    options.username = setting("DB_USERNAME");
    options.password = Some(setting("DB_PASSWORD"));

    let mut connection = ConnectionConfig::new(String::new());

    connection.source = Source::Postgres(options);

    connection
}

/// The value of the setting in the environment of the trial.
pub fn setting(name: &str) -> String {
    std::env::var(name).unwrap_or_default()
}
