//! Paths, worked out without looking at the disk.

/// The path from the folder, each step to the same folder or to the one above worked out. A whole path stays whole.
pub fn from_folder(path: &str, folder: &str) -> String {
    let joined = if path.starts_with(['/', '~']) { path.to_owned() } else { format!("{folder}/{path}") };
    let steps = steps_of(&joined);

    if joined.starts_with('/') { format!("/{steps}") } else { steps }
}

/// The path from the root, each step to the same folder or to the one above worked out.
pub fn from_root(path: &str) -> String {
    format!("/{}", steps_of(path))
}

/// Whether the path is the folder or lies in it.
pub fn is_in(folder: &str, path: &str) -> bool {
    let folder = folder.trim_end_matches('/');

    path.strip_prefix(folder).is_some_and(|rest| rest.is_empty() || rest.starts_with('/'))
}

fn steps_of(path: &str) -> String {
    let mut steps = Vec::new();

    for step in path.split('/') {
        match step {
            "" | "." => {}
            ".." => {
                steps.pop();
            }
            step => steps.push(step),
        }
    }

    steps.join("/")
}
