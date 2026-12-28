//! Variables set before a command.

use crate::argument::Argument;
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

/// The variables that only say how a program writes its text.
const TEXT_VARIABLES: [&str; 6] = ["LC_ALL", "LC_CTYPE", "LC_COLLATE", "LANG", "TZ", "COLUMNS"];

/// The variables that zsh keeps beside those of the context, such as `path` for `PATH`, and those by which it runs more.
const ZSH_VARIABLES: [&str; 13] = [
    "path",
    "fpath",
    "module_path",
    "functions",
    "commands",
    "aliases",
    "galiases",
    "saliases",
    "options",
    "chpwd_functions",
    "precmd_functions",
    "preexec_functions",
    "periodic_functions",
];

/// How long the name of a variable is at most that no program reads, such as `F`.
const OWN_NAME_LENGTH: usize = 2;

/// Whether the variable leaves what every program does as it is: one of the line itself, with a small letter in its name
/// or a very short one, or one on how text is written.
pub(super) fn is_harmless(assignment: &Argument<'_>) -> bool {
    let Some(text) = assignment.values.first().and_then(|value| value.text.as_deref()) else {
        return false;
    };

    let name = text.split(|byte| *byte == b'=').next().unwrap_or_default();

    is_assignment(text) && doubt_of(text).is_none() && (is_own_variable(name) || is_one_of(name, &TEXT_VARIABLES))
}

/// Whether the name is one of a variable of the line itself, which no program reads.
pub(super) fn is_own_variable(name: &[u8]) -> bool {
    let is_name = name.iter().all(|byte| byte.is_ascii_alphanumeric() || *byte == b'_')
        && name.first().is_some_and(|first| !first.is_ascii_digit());
    let has_own_name = name.len() <= OWN_NAME_LENGTH || name.iter().any(u8::is_ascii_lowercase);

    is_name && has_own_name && !is_one_of(name, &ZSH_VARIABLES)
}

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
