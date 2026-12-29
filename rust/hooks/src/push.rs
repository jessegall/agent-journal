//! Reads which branches a `git push` writes, the way Git reads its refspecs.

/// What a line says about a push to one branch.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub(crate) enum Push {
    /// It does not write the branch.
    Elsewhere,
    /// It writes the branch.
    Writes,
    /// The line does not say which branch it writes.
    Unnamed,
}

/// Options of `git` before its command that take the next word.
const GIT_OPTIONS_WITH_VALUE: &[&str] = &["-C", "-c", "--git-dir", "--work-tree", "--namespace", "--config-env"];

/// Long options of `git push` that take the next word.
const PUSH_OPTIONS_WITH_VALUE: &[&str] = &["--push-option", "--repo", "--receive-pack", "--exec"];

/// What the words after `git` say about a push to the branch of the remote; a remote of `*` is any of them. None for a
/// command that is no push.
pub(crate) fn push_to(arguments: &[Option<String>], remote: &str, branch: &str) -> Option<Push> {
    let after = after_push(arguments)?;
    let mut read = Written::read(after);
    let mut words = read.words.into_iter();
    let repository = words.next().or(read.repository.map(Some));
    let mut refspecs = Vec::new();

    while let Some(word) = words.next() {
        // `tag v1` is the tag of that name, never a branch.
        if word.as_deref() == Some("tag") {
            words.next();
            read.only_tags = true;
        } else {
            refspecs.push(word);
        }
    }

    if let Some(Some(repository)) = &repository
        && remote != "*"
        && repository != remote
    {
        return Some(Push::Elsewhere);
    }

    if read.writes_every_branch {
        return Some(Push::Writes);
    }

    let branch = short_name(branch);
    let answers = refspecs
        .iter()
        .map(|refspec| refspec.as_deref().map_or(Push::Unnamed, |refspec| push_of(refspec, branch, read.deletes)));
    let answers: Vec<_> = answers.collect();

    if answers.contains(&Push::Writes) {
        Some(Push::Writes)
    } else if answers.contains(&Push::Unnamed) || (refspecs.is_empty() && !read.only_tags) {
        Some(Push::Unnamed)
    } else {
        Some(Push::Elsewhere)
    }
}

/// The words after `push`, skipping the options of `git` itself; none for another command.
fn after_push(arguments: &[Option<String>]) -> Option<&[Option<String>]> {
    let mut at = 0;

    while let Some(Some(word)) = arguments.get(at) {
        if !word.starts_with('-') {
            return arguments.get(at + 1..).filter(|_| word == "push");
        }

        at += if GIT_OPTIONS_WITH_VALUE.contains(&word.as_str()) { 2 } else { 1 };
    }

    None
}

/// The words of a push, with what its options change about them.
#[derive(Default)]
struct Written {
    words: Vec<Option<String>>,
    repository: Option<String>,
    writes_every_branch: bool,
    deletes: bool,
    only_tags: bool,
}

impl Written {
    fn read(arguments: &[Option<String>]) -> Self {
        let mut read = Self::default();
        let mut arguments = arguments.iter();
        let mut reads_options = true;

        while let Some(argument) = arguments.next() {
            match argument.as_deref() {
                Some("--") if reads_options => reads_options = false,
                Some(flag) if reads_options && flag.starts_with("--") => {
                    let (name, value) = flag.split_once('=').map_or((flag, None), |(name, value)| (name, Some(value)));
                    let takes_next = value.is_none() && PUSH_OPTIONS_WITH_VALUE.contains(&name);
                    let value = if takes_next { arguments.next().cloned().flatten() } else { value.map(str::to_owned) };

                    if name == "--repo" {
                        read.repository = value;
                    }

                    read.writes_every_branch |=
                        ["--all", "--mirror", "--branches"].iter().any(|long| is_short_for(name, long));
                    read.deletes |= is_short_for(name, "--delete");
                    read.only_tags |= name == "--tags";
                }
                Some(flags) if reads_options && flags.len() > 1 && flags.starts_with('-') => {
                    let flags = flags.trim_start_matches('-');
                    let (switches, attached) =
                        flags.split_once('o').map_or((flags, None), |(before, rest)| (before, Some(rest)));

                    read.deletes |= switches.contains('d');

                    if attached == Some("") {
                        arguments.next();
                    }
                }
                _ => read.words.push(argument.clone()),
            }
        }

        read
    }
}

/// Whether Git takes the written name for the long option, as it takes any start of it that fits no other.
fn is_short_for(name: &str, long: &str) -> bool {
    name.len() >= 4 && long.starts_with(name)
}

/// What one refspec says about the branch.
fn push_of(refspec: &str, branch: &str, deletes: bool) -> Push {
    let refspec = refspec.strip_prefix('+').unwrap_or(refspec);
    let (source, target) = match refspec.split_once(':') {
        Some(("", "")) => return Push::Writes,
        Some((source, target)) => (source, target),
        None if !deletes && matches!(refspec, "HEAD" | "@") => return Push::Unnamed,
        None => (refspec, refspec),
    };

    if target.is_empty() {
        return if matches!(source, "HEAD" | "@") { Push::Unnamed } else { push_of(source, branch, deletes) };
    }

    if names(short_name(target), branch) { Push::Writes } else { Push::Elsewhere }
}

/// The name of a branch without the folders Git puts before it.
fn short_name(name: &str) -> &str {
    name.strip_prefix("refs/heads/").or_else(|| name.strip_prefix("heads/")).unwrap_or(name)
}

/// Whether the target, which can hold one `*`, is the branch.
fn names(target: &str, branch: &str) -> bool {
    if branch == "*" {
        return true;
    }

    match target.split_once('*') {
        Some((start, end)) => {
            branch.len() >= start.len() + end.len() && branch.starts_with(start) && branch.ends_with(end)
        }
        None => target == branch,
    }
}
