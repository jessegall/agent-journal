//! The GitHub Actions identity authorized to release the machine program.

/// The immutable identifier of the GitHub repository.
pub const REPOSITORY: &str = "1354548820";

/// Who a seal has to come from: the repository, the workflow, the branch and the issuer that vouched for the builder.
#[derive(Clone, Copy, Debug)]
pub struct Source<'a> {
    /// The immutable number of the repository.
    pub repository: &'a str,
    /// The workflow with its whole reference.
    pub workflow: &'a str,
    /// The whole reference of the branch.
    pub branch: &'a str,
    /// Who vouched for who was building.
    pub issuer: &'a str,
}

impl Source<'static> {
    /// The one source the programs of this journal have, built into them.
    pub const OURS: Self = Self {
        repository: REPOSITORY,
        workflow: "https://github.com/jessegall/agent-journal/.github/workflows/program.yml@refs/heads/version-6",
        branch: "refs/heads/version-6",
        issuer: "https://token.actions.githubusercontent.com",
    };
}
