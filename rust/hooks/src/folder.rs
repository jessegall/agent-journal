//! Whether a tool stays in the folder of its agent.
//!
//! Only a line that surely stays inside is let through here: every doubt counts as leaving, and PHP looks at the paths.

use serde_json::Value;

use crate::tool::ToolUse;

/// Marks with which a line can name a place that does not stand in it, or step out of a folder.
const UNCLEAR: [&str; 4] = ["~", "$", "`", ".."];

/// Programs that go to another folder, also without naming one.
const MOVING: [&str; 3] = ["cd", "pushd", "popd"];

/// The one file outside every folder that holds nothing.
const NOTHING: &str = "/dev/null";

/// The fields in which a program names the folder a command runs in.
const FOLDER_FIELDS: [&str; 2] = ["workdir", "cwd"];

/// Whether the tool may reach a file outside the folder.
pub fn may_leave(folder: &str, tool: &ToolUse) -> bool {
    let text_of = |field: &str| tool.input.get(field).and_then(Value::as_str);
    let is_inside = |place: &str| !place.contains("..") && (!place.starts_with('/') || is_in(folder, place));
    let stands_inside = tool.folder.as_deref().is_some_and(|place| place.starts_with('/') && is_inside(place));

    let Some(command) = text_of("command") else {
        return true;
    };

    !stands_inside
        || !FOLDER_FIELDS.iter().filter_map(|field| text_of(field)).all(is_inside)
        || !stays_in(folder, command)
}

/// Whether nothing in the line names a place outside the folder.
pub fn stays_in(folder: &str, line: &str) -> bool {
    !UNCLEAR.iter().any(|mark| line.contains(mark))
        && !moves_blindly(line)
        && line
            .split(|sign: char| !is_of_path(sign))
            .filter(|word| word.contains('/'))
            .all(|path| is_path_inside(folder, path))
}

/// Whether the path is the folder or lies in it.
fn is_in(folder: &str, path: &str) -> bool {
    let folder = folder.trim_end_matches('/');

    !folder.is_empty() && path.strip_prefix(folder).is_some_and(|rest| rest.is_empty() || rest.starts_with('/'))
}

/// Whether the line goes to a folder it does not name: `cd` alone goes home, and `cd -` to the one before.
fn moves_blindly(line: &str) -> bool {
    MOVING.iter().any(|program| {
        line.split(program).collect::<Vec<_>>().windows(2).any(|around| {
            let [before, after] = around else {
                return false;
            };

            !before.ends_with(is_of_path) && !after.starts_with(is_of_path) && !names_folder(after)
        })
    })
}

/// Whether what stands after a program that moves begins with a folder.
fn names_folder(after: &str) -> bool {
    after.trim_start_matches([' ', '\t']).starts_with(|sign: char| sign.is_ascii_alphanumeric() || "/._".contains(sign))
}

/// Whether the path starts at the current folder, or names one inside the folder.
fn is_path_inside(folder: &str, path: &str) -> bool {
    path.starts_with(|sign: char| sign.is_ascii_alphanumeric() || "_.*?".contains(sign))
        || path == NOTHING
        || is_in(folder, path)
}

/// Whether the sign can stand in a path written without quotes.
fn is_of_path(sign: char) -> bool {
    sign.is_ascii_alphanumeric() || "_.-+*?@%/".contains(sign)
}
