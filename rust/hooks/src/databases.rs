//! The databases of the journal, reached as a user of their own (App\Engine\Sessions\Models\Support\HookDatabaseUser), which can open only
//! what the answers need.

use std::time::Duration;

use laravel::config::database::{ConnectionConfig, Database, PostgresOptions, Source};
use laravel::config::{Config, Env};

use crate::digest::hash_of;

/// The connection to the database of the journal.
const JOURNAL: &str = "postgres";

/// The connection to what agents taught about commands, which the journal keeps in a database of its own.
pub const SHELL: &str = "shell";

/// What the name of that database ends with, after that of the journal.
const SHELL_SUFFIX: &str = "_shell";

/// What the name of the user ends with, after that of the database of the journal.
const USER_SUFFIX: &str = "_hooks";

/// What stands before the key of the journal in the text the password is made from.
const PASSWORD_PREFIX: &str = "hooks-database:";

/// How many connections to the database of the journal are open at most.
const MOST_CONNECTIONS: u32 = 20;

/// How long a hook waits for a connection before PHP has to answer it.
const PATIENCE: Duration = Duration::from_secs(3);

/// Connects to both, when the environment says where they are.
pub fn connect(config: &mut Config, env: &Env) {
    let (Some(name), Some(key)) = (env.get::<String>("DB_DATABASE"), env.get::<String>("APP_KEY")) else {
        return;
    };
    let shell_name = env.get("SHELL_DB_DATABASE").unwrap_or_else(|| format!("{name}{SHELL_SUFFIX}"));
    let mut options = PostgresOptions::default();

    options.host = env.get("DB_HOST").unwrap_or(options.host);
    options.port = env.get("DB_PORT").unwrap_or(options.port);
    options.username = format!("{name}{USER_SUFFIX}");
    options.password = Some(hash_of(format!("{PASSWORD_PREFIX}{key}").as_bytes()));

    let database = config.section_mut::<Database>();

    JOURNAL.clone_into(&mut database.default);
    database.add_connection(JOURNAL, connection_to(name, options.clone()).max_connections(MOST_CONNECTIONS));
    database.add_connection(SHELL, connection_to(shell_name, options).max_connections(1));
}

/// The connection to the database with the name.
fn connection_to(name: String, mut options: PostgresOptions) -> ConnectionConfig {
    let mut connection = ConnectionConfig::new(String::new());

    options.database = Some(name);
    connection.source = Source::Postgres(options);
    connection.acquire_timeout = PATIENCE.into();

    connection
}
