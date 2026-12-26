//! Whether hooks come here. The front door asks it every second, and sends every hook to PHP while it is a no.

use laravel::db;
use laravel::http::StatusCode;
use serde_json::Value;

/// Says yes while the setting is on and the database can be reached.
pub async fn takes_hooks() -> StatusCode {
    // The view holds one setting: whether the journal prepares what an agent may use next (App\Engine\States\ToolCardReader).
    let value = db::query!("SELECT value::text FROM hook_settings").select_one_as::<String>().await;
    let is_on = match value {
        Ok(value) => value.and_then(|text| serde_json::from_str(&text).ok()) == Some(Value::Bool(true)),
        Err(fault) => {
            tracing::error!(%fault, "The database cannot be reached, so the hooks go to PHP.");

            false
        }
    };

    if is_on { StatusCode::NO_CONTENT } else { StatusCode::SERVICE_UNAVAILABLE }
}
