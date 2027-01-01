//! The build script of every program: it compiles in the digest of what the program is built from, which
//! `rust/sources.sh` works out.

use std::error::Error;
use std::path::Path;
use std::process::Command;

/// Gives the program its digest as `JOURNAL_SOURCES`, and has cargo work it out again when one of its files changes.
pub fn main() -> Result<(), Box<dyn Error>> {
    let manifest = std::env::var("CARGO_MANIFEST_DIR")?;
    let folder = Path::new(&manifest);
    let name = folder.file_name().and_then(|name| name.to_str()).ok_or("the crate has no folder name")?;
    let root = folder.parent().and_then(Path::parent).ok_or("the crate is in no workspace")?;

    for file in ask(root, &[name, "files"])?.lines() {
        println!("cargo:rerun-if-changed={}", root.join(file).display());
    }

    println!("cargo:rustc-env=JOURNAL_SOURCES={}", ask(root, &[name])?.trim());

    Ok(())
}

/// What the script of the sources prints for these words.
fn ask(root: &Path, words: &[&str]) -> Result<String, Box<dyn Error>> {
    let answer = Command::new("sh").arg(root.join("rust/sources.sh")).args(words).output()?;

    if !answer.status.success() {
        return Err(String::from_utf8_lossy(&answer.stderr).into_owned().into());
    }

    Ok(String::from_utf8(answer.stdout)?)
}
