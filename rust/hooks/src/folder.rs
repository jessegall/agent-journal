//! Whether a tool stays in the folder of its agent.
//!
//! Only a line that surely stays inside is let through here: every doubt counts as leaving, and PHP looks at the paths.

use crate::tool::{ToolType, ToolUse};

/// Marks with which a line can name a place that does not stand in it, or step out of a folder.
const UNCLEAR: [&str; 4] = ["~", "$", "`", ".."];

/// Programs that go to another folder, also without naming one.
const MOVING: [&str; 3] = ["cd", "pushd", "popd"];

/// The one file outside every folder that holds nothing.
const NOTHING: &str = "/dev/null";

/// The fields in which a tool that reads or changes files names them.
const FILE_FIELDS: [&str; 3] = ["file_path", "notebook_path", "path"];

/// What opens the line of a patch that names a file.
const PATCH_FILES: [&str; 4] = ["*** Add File: ", "*** Update File: ", "*** Delete File: ", "*** Move to: "];

/// The fields in which a program names the folder a command runs in.
const FOLDER_FIELDS: [&str; 2] = ["workdir", "cwd"];

/// Whether the tool may reach a file outside the folder.
pub fn may_leave(folder: &str, tool: &ToolUse) -> bool {
    let is_file_inside = |file: &str| is_place_inside(folder, file);
    let stays = match tool.sort {
        ToolType::Shell => {
            fields_of(tool, &FOLDER_FIELDS).all(is_file_inside)
                && fields_of(tool, &["command"]).next().is_some_and(|line| stays_in(folder, line))
        }
        // One that names no file searches where it stands.
        ToolType::Read => files_of(tool).into_iter().chain(whole_pattern_of(tool)).all(is_file_inside),
        ToolType::Write => {
            let files = files_of(tool);

            !files.is_empty() && files.into_iter().all(is_file_inside)
        }
        _ => false,
    };

    !stays || !tool.folder.as_deref().is_some_and(|place| place.starts_with('/') && is_place_inside(folder, place))
}

/// The files the tool names: in its fields, or in the patch it was given.
fn files_of(tool: &ToolUse) -> Vec<&str> {
    let patch = fields_of(tool, &["command"]).flat_map(str::lines);
    let patched = patch.filter_map(|line| PATCH_FILES.iter().find_map(|header| line.strip_prefix(header)));

    fields_of(tool, &FILE_FIELDS).chain(patched).map(str::trim).collect()
}

/// The pattern of a search that says where it begins, such as one from the root on.
fn whole_pattern_of(tool: &ToolUse) -> Option<&str> {
    fields_of(tool, &["pattern"]).find(|pattern| ["/", "~", "../"].iter().any(|start| pattern.starts_with(start)))
}

/// What the tool was given in the fields, of those it has.
fn fields_of<'tool>(tool: &'tool ToolUse, fields: &[&str]) -> impl Iterator<Item = &'tool str> {
    fields.iter().filter_map(|field| tool.input.get(field)?.as_str())
}

/// Whether the place, as a tool is given it, is the folder or lies in it.
fn is_place_inside(folder: &str, place: &str) -> bool {
    !place.contains("..") && !place.starts_with('~') && (!place.starts_with('/') || is_in(folder, place))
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
