//! What a redirect does to files and devices.

use crate::classifying::words::is_one_of;
use crate::classifying::{Action, Actions, Unresolved};
use crate::{Redirect, RedirectType};

/// The places a redirect can use without touching a file.
const HARMLESS_PLACES: [&str; 5] = ["/dev/null", "/dev/stdin", "/dev/stdout", "/dev/stderr", "-"];

/// What a redirect points at.
#[derive(Clone, Copy, PartialEq, Eq)]
enum Target {
    /// Text that stands in the line.
    HereText,
    /// A place that is only known when the line runs.
    Dynamic,
    /// A place that is no file.
    Harmless,
    /// A connection to another machine.
    NetworkDevice,
    /// Another device.
    UnknownDevice,
    /// A file.
    File,
}

/// What the redirect does.
pub(super) fn redirect_actions(redirect: &Redirect<'_>) -> Actions {
    match target_of(redirect) {
        Target::File => file_actions_of(redirect),
        Target::NetworkDevice => Actions::of(&[Action::Network]),
        Target::HereText | Target::Dynamic | Target::Harmless | Target::UnknownDevice => Actions::NONE,
    }
}

impl Redirect<'_> {
    /// Whether it writes to a file, also to one whose name is only known once the line runs.
    pub fn writes_file(&self) -> bool {
        let reaches_file = matches!(target_of(self), Target::File | Target::Dynamic | Target::UnknownDevice);

        reaches_file && file_actions_of(self).has(Action::Write)
    }
}

/// Why it is not known what the redirect does.
pub(super) fn redirect_doubts(redirect: &Redirect<'_>) -> Option<Unresolved> {
    let touches_files = !file_actions_of(redirect).is_empty();

    match target_of(redirect) {
        Target::Dynamic if touches_files => Some(Unresolved::DynamicArgument),
        Target::UnknownDevice => Some(Unresolved::UnsupportedSyntax),
        _ => None,
    }
}

/// What the redirect points at.
fn target_of(redirect: &Redirect<'_>) -> Target {
    if redirect.here_document.is_some() || redirect.redirect_type == RedirectType::HereString {
        return Target::HereText;
    }

    redirect.target.literal().map_or(Target::Dynamic, |place| target_named(&place))
}

/// What a place is that is written out.
fn target_named(place: &[u8]) -> Target {
    if is_one_of(place, &HARMLESS_PLACES) || is_descriptor(place) {
        Target::Harmless
    } else if place.starts_with(b"/dev/tcp/") || place.starts_with(b"/dev/udp/") {
        Target::NetworkDevice
    } else if place.starts_with(b"/dev/") {
        Target::UnknownDevice
    } else {
        Target::File
    }
}

/// Whether the place is an open file by its number, such as `/dev/fd/3`.
fn is_descriptor(place: &[u8]) -> bool {
    place.strip_prefix(b"/dev/fd/").is_some_and(|number| !number.is_empty() && number.iter().all(u8::is_ascii_digit))
}

/// Whether the redirect sends output to an output that is open already, such as `2>&1`. With a name behind it the shell
/// writes a file of that name.
fn is_to_open_output(redirect: &Redirect<'_>) -> bool {
    redirect.target.literal().is_some_and(|place| {
        let number = place.strip_suffix(b"-").unwrap_or(&place);

        number.iter().all(u8::is_ascii_digit)
    })
}

/// What a redirect of this sort does to a file.
fn file_actions_of(redirect: &Redirect<'_>) -> Actions {
    match redirect.redirect_type {
        RedirectType::DuplicateOutput if !is_to_open_output(redirect) => Actions::of(&[Action::Write]),
        RedirectType::Input => Actions::of(&[Action::Read]),
        RedirectType::Output
        | RedirectType::Append
        | RedirectType::Clobber
        | RedirectType::OutputAndError
        | RedirectType::AppendOutputAndError => Actions::of(&[Action::Write]),
        RedirectType::ReadWrite => Actions::of(&[Action::Read, Action::Write]),
        RedirectType::DuplicateInput
        | RedirectType::DuplicateOutput
        | RedirectType::HereDocument
        | RedirectType::HereDocumentStrippingTabs
        | RedirectType::HereString => Actions::NONE,
    }
}
