//! Which paths hold something private, such as a key, the same as PHP says (App\Engine\Projects\PrivatePathRule).

/// The names that are private wherever they stand in a path, in lower case.
const NAMES: [&str; 12] = [
    ".ssh",
    ".aws",
    ".gnupg",
    ".kube",
    ".docker",
    ".netrc",
    ".npmrc",
    ".pgpass",
    ".git-credentials",
    ".journal",
    "keychains",
    "auth.json",
];

/// How a private name begins, whatever comes after it.
const BEGINNINGS: [&str; 5] = [".credentials", "id_rsa", "id_dsa", "id_ecdsa", "id_ed25519"];

/// How the name of a file with a key ends.
const KEY_ENDINGS: [&str; 4] = [".pem", ".key", ".p12", ".pfx"];

/// The signs of a pattern, which could stand for something private.
const PATTERN_SIGNS: [char; 4] = ['*', '?', '[', '{'];

/// Whether a part of the path is private or could stand for something private, or whether it lies in the folder a driver
/// keeps in a home folder.
pub fn is_private(path: &str, driver_folders: &[String]) -> bool {
    path.split('/').any(is_private_part) || is_of_driver(path, driver_folders)
}

fn is_private_part(part: &str) -> bool {
    let name = part.to_lowercase();
    let is_key = KEY_ENDINGS.iter().any(|ending| name.strip_suffix(ending).is_some_and(|start| !start.is_empty()));
    let is_environment = name.strip_prefix(".env").is_some_and(|rest| !rest.starts_with(".example"));

    NAMES.contains(&name.as_str())
        || BEGINNINGS.iter().any(|start| name.starts_with(start))
        || is_key
        || is_environment
        || (name.contains(PATTERN_SIGNS) && (name.starts_with('.') || !names_extension(&name)))
}

/// Whether the pattern ends in the extension of an ordinary file, such as `*.md`.
fn names_extension(name: &str) -> bool {
    name.rsplit_once('.').is_some_and(|(start, end)| {
        !start.is_empty() && !end.is_empty() && end.chars().all(|sign| sign.is_alphanumeric() || sign == '_')
    })
}

/// Whether the path lies in the folder a driver keeps in a home folder, or is a file of the same name beside it.
fn is_of_driver(path: &str, driver_folders: &[String]) -> bool {
    let path = path.to_lowercase();
    let Some(inside) = inside_home(&path) else {
        return false;
    };

    driver_folders.iter().any(|folder| {
        inside
            .strip_prefix(folder.to_lowercase().as_str())
            .is_some_and(|rest| rest.is_empty() || rest.starts_with(['/', '.']))
    })
}

/// What stands in the path after its home folder, however that is written; none for a path elsewhere.
fn inside_home(path: &str) -> Option<&str> {
    let short = ["~/", "$home/", "${home}/", "/root/"].iter().find_map(|home| path.strip_prefix(home));
    let of_user = || ["/users/", "/home/"].iter().find_map(|homes| path.strip_prefix(homes)?.split_once('/'));

    short.or_else(|| of_user().map(|(_, inside)| inside))
}
