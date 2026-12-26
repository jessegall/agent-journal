//! What a command does.

use serde::Deserialize;

/// One thing a command does.
#[derive(Clone, Copy, Debug, PartialEq, Eq, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Action {
    /// Reads files or shows something.
    Read,
    /// Makes files.
    Write,
    /// Changes files that are there.
    Edit,
    /// Removes files.
    Delete,
    /// Reaches another machine.
    Network,
    /// Starts, stops or signals other programs.
    ProcessControl,
    /// Runs as another user.
    Elevate,
    /// Works with the history of a repository.
    VersionControl,
    /// Adds or removes libraries.
    PackageInstall,
    /// Checks the code, as tests and linters do.
    Verification,
    /// Makes the files a project ships.
    Build,
}

impl Action {
    /// Every action, in the order in which they are named.
    pub const ALL: [Self; 11] = [
        Self::Read,
        Self::Write,
        Self::Edit,
        Self::Delete,
        Self::Network,
        Self::ProcessControl,
        Self::Elevate,
        Self::VersionControl,
        Self::PackageInstall,
        Self::Verification,
        Self::Build,
    ];

    /// The name under which it is stored and sent.
    pub const fn name(self) -> &'static str {
        match self {
            Self::Read => "read",
            Self::Write => "write",
            Self::Edit => "edit",
            Self::Delete => "delete",
            Self::Network => "network",
            Self::ProcessControl => "process_control",
            Self::Elevate => "elevate",
            Self::VersionControl => "version_control",
            Self::PackageInstall => "package_install",
            Self::Verification => "verification",
            Self::Build => "build",
        }
    }

    /// The action with this name.
    pub fn named(name: &str) -> Option<Self> {
        Self::ALL.into_iter().find(|action| action.name() == name)
    }
}

/// The things a command does, each once.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq, Deserialize)]
#[serde(from = "Vec<Action>")]
pub struct Actions(u16);

impl Actions {
    /// No action.
    pub const NONE: Self = Self(0);

    /// These actions.
    pub const fn of(actions: &[Action]) -> Self {
        let mut bits = 0;
        let mut rest = actions;

        while let [action, after @ ..] = rest {
            bits |= 1 << *action as u16;
            rest = after;
        }

        Self(bits)
    }

    /// Whether the action is one of them.
    pub const fn has(self, action: Action) -> bool {
        self.0 & (1 << action as u16) != 0
    }

    /// Whether there are none.
    pub const fn is_empty(self) -> bool {
        self.0 == 0
    }

    /// These and the others.
    pub const fn with(self, others: Self) -> Self {
        Self(self.0 | others.0)
    }

    /// Whether each of them is one of the others.
    pub const fn are_within(self, others: Self) -> bool {
        self.0 & !others.0 == 0
    }

    /// Each of them, in the order in which they are named.
    pub fn iter(self) -> impl Iterator<Item = Action> {
        Action::ALL.into_iter().filter(move |action| self.has(*action))
    }
}

impl From<Vec<Action>> for Actions {
    fn from(actions: Vec<Action>) -> Self {
        Self::of(&actions)
    }
}

impl FromIterator<Action> for Actions {
    fn from_iter<T: IntoIterator<Item = Action>>(actions: T) -> Self {
        actions.into_iter().fold(Self::NONE, |all, action| all.with(Self::of(&[action])))
    }
}
