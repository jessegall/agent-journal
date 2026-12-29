//! The program can check its build or refuse an incomplete release without opening its settings.

use std::process::Command;

#[test]
fn check_refuses_an_incomplete_release() -> std::io::Result<()> {
    let executable = env!("CARGO_BIN_EXE_journal-machine");
    assert!(Command::new(executable).arg("check").env_remove("HOME").status()?.success());
    let folder = std::env::temp_dir().join(format!("journal-machine-check-{}", std::process::id()));
    let status = Command::new(executable)
        .args(["check", &folder.to_string_lossy(), "1.0.0", &"a".repeat(64)])
        .env_remove("HOME")
        .status()?;
    assert!(!status.success());

    Ok(())
}
