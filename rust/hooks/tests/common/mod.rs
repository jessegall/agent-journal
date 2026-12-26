//! The program as the tests run it.

use laravel::Application;

/// The whole program, with a key of its own and nothing of the machine it runs on.
pub fn create() -> Application {
    hooks::configure().for_testing(env!("CARGO_MANIFEST_DIR")).create()
}
