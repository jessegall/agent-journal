//! Which paths hold something private, such as a key, the same as PHP says (App\Engine\Projects\PrivatePathRule).

use crate::places::{comparable, folded, is_in};

/// The names that are private wherever they stand in a path, in lower case.
pub const NAMES: [&str; 33] = [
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
    ".pypirc",
    ".azure",
    ".terraform.d",
    ".vault-token",
    ".password-store",
    ".zsh_history",
    ".zsh_sessions",
    ".bash_history",
    ".psql_history",
    ".mysql_history",
    "cookies",
    "logins.json",
    "login data",
    "firefox",
    ".mozilla",
    "chrome",
    "chromium",
    "credentials.json",
    ".mcp.json",
    ".dev.vars",
    ".yarnrc.yml",
];

/// The folders and files that are private where their names follow each other.
pub const PATHS: [&str; 7] = [
    ".cargo/credentials",
    ".cargo/credentials.toml",
    ".gem/credentials",
    ".config/gh",
    ".config/gcloud",
    ".config/journal",
    ".claude/settings.local.json",
];

/// The folders in a home folder that hold a sign-in next to what a program keeps there.
pub const SIGN_IN_HOLDERS: [&str; 4] = [".config", ".claude", ".codex", ".composer"];

/// The folders in a home folder whose whole contents are a sign-in.
pub const SIGN_IN_FOLDERS: [&str; 3] = [".config/gh", ".config/gcloud", ".config/journal"];

/// How a private name begins, whatever comes after it.
pub const BEGINNINGS: [&str; 6] = [
    ".credentials",
    "id_rsa",
    "id_dsa",
    "id_ecdsa",
    "id_ed25519",
    ".journal.",
];

/// How the name of a file with a key or a dump of a database ends.
pub const KEY_ENDINGS: [&str; 17] = [
    ".pem",
    ".key",
    ".p12",
    ".pfx",
    ".sql",
    ".dump",
    ".sql.gz",
    ".sql.bz2",
    ".sql.zst",
    ".dump.gz",
    ".tfvars",
    ".tfstate",
    ".tfstate.backup",
    ".jks",
    ".keystore",
    ".kdbx",
    ".ppk",
];

/// The signs of a pattern, which could stand for something private.
const PATTERN_SIGNS: [char; 4] = ['*', '?', '[', '{'];

/// Whether a part of the path is private or could stand for something private, or whether it lies in the folder a driver
/// keeps in a home folder.
pub fn is_private(path: &str, driver_folders: &[String]) -> bool {
    // As written too: a step up behind a private name does not hide it.
    let is_named = [folded(path), comparable(path)].iter().any(|spelling| {
        let is_path = PATHS.iter().any(|known| format!("/{spelling}/").contains(&format!("/{known}/")));

        is_path || spelling.split('/').any(is_private_part)
    });

    is_named || is_of_driver(path, driver_folders)
}

/// Whether the path in a home folder is a sign-in, which stays closed also in a folder that is open.
pub fn is_sign_in(path: &str) -> bool {
    let path = comparable(path);
    let Some(inside) = inside_home(&path) else {
        return false;
    };
    let name = inside.rsplit('/').next().unwrap_or_default();

    name == "auth.json"
        || name.starts_with(".credentials")
        || SIGN_IN_FOLDERS.iter().any(|folder| is_in(folder, inside))
}

/// Whether going through the folder would reach a sign-in.
pub fn holds_sign_ins(folder: &str) -> bool {
    let spelling = comparable(folder);

    is_sign_in(folder) || inside_home(&spelling).is_some_and(|inside| SIGN_IN_HOLDERS.contains(&inside))
}

/// Whether one part of a folded path is private.
fn is_private_part(name: &str) -> bool {
    is_private_name(name, &[])
        || name.contains('{')
        || (name.contains(PATTERN_SIGNS) && (name.starts_with('.') || !names_extension(name)))
}

/// Whether the pattern ends in the extension of an ordinary file, such as `*.md`.
fn names_extension(name: &str) -> bool {
    name.rsplit_once('.').is_some_and(|(start, end)| {
        !start.is_empty() && !end.is_empty() && end.chars().all(|sign| sign.is_alphanumeric() || sign == '_')
    })
}

/// Whether the path lies in the folder a driver keeps in a home folder, or is a file of the same name beside it.
fn is_of_driver(path: &str, driver_folders: &[String]) -> bool {
    let path = comparable(path);
    let Some(inside) = inside_home(&path) else {
        return false;
    };

    driver_folders.iter().any(|folder| {
        inside.strip_prefix(folded(folder).as_str()).is_some_and(|rest| rest.is_empty() || rest.starts_with(['/', '.']))
    })
}

/// What stands in the path after its home folder, however that is written; none for a path elsewhere.
fn inside_home(path: &str) -> Option<&str> {
    let short = ["~/", "$home/", "${home}/", "/root/"].iter().find_map(|home| path.strip_prefix(home));
    let of_user = || ["/users/", "/home/"].iter().find_map(|homes| path.strip_prefix(homes)?.split_once('/'));

    short.or_else(|| of_user().map(|(_, inside)| inside))
}

/// The private names that are ordinary folders in a project, such as `.docker` with its Dockerfiles.
const ORDINARY_IN_PROJECT: [&str; 7] =
    [".docker", "keychains", "cookies", "firefox", ".mozilla", "chrome", "chromium"];

/// The files that stay private in a folder that is ordinary in a project.
const PRIVATE_IN_PROJECT: [&str; 1] = [".docker/config.json"];

/// The ending of a private name that is ordinary code in a project.
const CODE_ENDING: &str = ".sql";

/// Whether a file or folder of a project is private, by its path from the project. The signs of a pattern are plain
/// signs here, as in a folder named `[id]`.
pub fn is_private_in_project(path: &str) -> bool {
    let path = comparable(path);
    let whole = format!("/{path}/");
    let is_path = PATHS.iter().chain(&PRIVATE_IN_PROJECT).any(|known| whole.contains(&format!("/{known}/")));

    is_path || path.split('/').any(|name| !ORDINARY_IN_PROJECT.contains(&name) && is_private_name(name, &[CODE_ENDING]))
}

/// Whether the folded name of a file or folder is private, but for the endings that are open here.
fn is_private_name(name: &str, open_endings: &[&str]) -> bool {
    let is_key = KEY_ENDINGS
        .iter()
        .filter(|ending| !open_endings.contains(ending))
        .any(|ending| name.strip_suffix(ending).is_some_and(|start| !start.is_empty()));
    let is_environment = name.strip_prefix(".env").is_some_and(|rest| !rest.starts_with(".example"));

    NAMES.contains(&name) || BEGINNINGS.iter().any(|start| name.starts_with(start)) || is_key || is_environment
}
