//! A path inside a project, checked before the disk is touched.

use paths::places::folded;
use paths::private::is_private_in_project;

use crate::Refusal;

/// The most bytes of a path.
const BYTES_MOST: usize = 4096;

/// The folder Git keeps its own files in, which a person does not read here.
pub(crate) const GIT: &str = ".git";

/// The steps from the project to a file or folder in it; none for the project itself.
#[derive(Clone, Debug, Eq, PartialEq)]
pub struct Place(Vec<String>);

impl Place {
    /// The place of this path; refused when it could lead out of the project, or when a step of it is private. The names
    /// are private here beside those that always are.
    pub fn of(path: &str, names: &[String]) -> Result<Self, Refusal> {
        if path.is_empty() {
            return Ok(Self(Vec::new()));
        }

        let steps: Vec<String> = path.split('/').map(str::to_owned).collect();
        let is_plain =
            path.len() <= BYTES_MOST && !path.contains(['\0', '\\']) && steps.iter().all(|step| is_step(step));

        if !is_plain {
            Err(Refusal::Malformed)
        } else if is_closed(path, names) {
            Err(Refusal::Private)
        } else {
            Ok(Self(steps))
        }
    }

    /// The steps, from the project on.
    pub(crate) fn steps(&self) -> &[String] {
        &self.0
    }

    /// Whether what has this name in the folder is private.
    pub(crate) fn holds_private(&self, name: &str, names: &[String]) -> bool {
        let folder = self.0.join("/");

        is_closed(&if folder.is_empty() { name.to_owned() } else { format!("{folder}/{name}") }, names)
    }
}

fn is_step(step: &str) -> bool {
    !step.is_empty() && step != "." && step != ".."
}

pub(crate) fn is_closed(path: &str, names: &[String]) -> bool {
    let is_named = |step: &str| {
        let step = folded(step);

        step == GIT || names.iter().any(|name| folded(name) == step)
    };

    is_private_in_project(path) || path.split('/').any(is_named)
}
