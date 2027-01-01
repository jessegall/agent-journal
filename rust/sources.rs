//! What a program says with `--sources`: the digest of what it was built from.

/// Prints the digest and says so, when `--sources` is all the program was asked.
pub fn told() -> bool {
    let asked = std::env::args_os().skip(1).eq(["--sources"]);

    if asked {
        println!("{}", env!("JOURNAL_SOURCES"));
    }

    asked
}
