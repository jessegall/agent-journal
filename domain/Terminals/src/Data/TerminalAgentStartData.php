<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Data\Builders\TerminalAgentStartDataBuilder;
use SensitiveParameter;

/**
 * A child agent the waiter beside its parent's terminal starts without a window: the values the launcher starts a chat
 * with.
 */
#[Buildable]
final class TerminalAgentStartData extends JournalData
{
    use TerminalAgentStartDataBuilder;

    /**
     * @param  string  $session  the run its hooks and tools report to
     * @param  string  $token  the key they report with
     * @param  string  $driver
     * @param  string  $driverLabel
     * @param  string  $model
     * @param  string  $effort
     * @param  Option<string>  $skipFlag  present when the driver skips its permission questions
     * @param  Option<string>  $branch  the branch of its own copy, or none when it works in the parent's folder
     * @param  Option<string>  $startBranch  the branch a new copy starts from when the parent reports it
     * @param  string  $previousRun  the run whose session it goes on with; blank for a new one
     * @param  Option<string>  $loginKey  the key with which its launcher alone gets the login of its account
     * @param  Option<string>  $webFlag  the driver's own flag to go without its web tools; none when it opens web pages
     * @param  Option<string>  $extraFiles  the files a new copy takes from the folder, one on each line
     * @param  Option<string>  $otherModels  the models to go on with when its own does not answer, split by commas
     * @param  Option<string>  $startCommit  the commit a new copy starts at, in place of the branch
     */
    public function __construct(
        public readonly string $session,
        public readonly string $token,
        public readonly string $driver,
        public readonly string $driverLabel,
        public readonly string $model,
        public readonly string $effort,
        public readonly Option $skipFlag,
        public readonly Option $branch,
        public readonly Option $startBranch,
        public readonly string $previousRun,
        #[SensitiveParameter]
        public readonly Option $loginKey,
        public readonly Option $webFlag,
        public readonly Option $extraFiles = new None(),
        public readonly Option $otherModels = new None(),
        public readonly Option $startCommit = new None(),
    ) {}

    /**
     * The same start with the files the project has a new copy take.
     *
     * @param  list<string>  $paths
     * @return self
     */
    public function withExtraFiles(array $paths): self
    {
        if ($paths === []) {
            return $this;
        }

        return clone ($this, ['extraFiles' => new Some(implode("\n", $paths))]);
    }

    /**
     * The same start with the commit its new copy starts at; none starts at the branch.
     *
     * @param  Option<string>  $commit
     * @return self
     */
    public function withStartCommit(Option $commit): self
    {
        return clone ($this, ['startCommit' => $commit]);
    }

    /**
     * The same start with the driver's flag to go without its web tools; with none it opens web pages.
     *
     * @param  Option<string>  $webFlag
     * @return self
     */
    public function withWebFlag(Option $webFlag): self
    {
        return clone ($this, ['webFlag' => $webFlag]);
    }
}
