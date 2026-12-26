//! Variables set before a command.

use crate::classifying::Unresolved;
use crate::classifying::words::is_one_of;

/// The variables that change which program runs or what it loads.
const CONTEXT_VARIABLES: [&str; 19] = [
    "PATH",
    "BASH_ENV",
    "ENV",
    "IFS",
    "SHELLOPTS",
    "BASHOPTS",
    "PROMPT_COMMAND",
    "LD_PRELOAD",
    "LD_LIBRARY_PATH",
    "LD_AUDIT",
    "DYLD_INSERT_LIBRARIES",
    "DYLD_LIBRARY_PATH",
    "GIT_EXEC_PATH",
    "GIT_DIR",
    "GIT_CONFIG",
    "GIT_CONFIG_GLOBAL",
    "PERL5LIB",
    "PYTHONPATH",
    "NODE_OPTIONS",
];

/// Why the assignment `NAME=value` leaves the command after it unknown.
pub(super) fn doubt_of(assignment: &[u8]) -> Option<Unresolved> {
    let mut name = assignment.split(|byte| *byte == b'=').next()?;

    while let [before @ .., b'+'] = name {
        name = before;
    }

    let changes_program = is_one_of(name, &CONTEXT_VARIABLES) || name.starts_with(b"BASH_FUNC_");

    changes_program.then_some(Unresolved::UnresolvedExecutable)
}

/// Whether the text sets a variable, as `NAME=value` does.
pub(super) fn is_assignment(text: &[u8]) -> bool {
    let length = text.iter().take_while(|byte| byte.is_ascii_alphanumeric() || **byte == b'_').count();
    let starts_as_name = text.first().is_some_and(|first| !first.is_ascii_digit());

    length > 0 && starts_as_name && text.get(length) == Some(&b'=')
}
