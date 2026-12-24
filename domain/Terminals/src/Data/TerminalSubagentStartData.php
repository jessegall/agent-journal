<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Data\Builders\TerminalSubagentStartDataBuilder;
use SensitiveParameter;

/**
 * A subagent the waiter beside its parent's terminal starts without a window: the values the launcher starts a chat with.
 */
#[Buildable]
final class TerminalSubagentStartData extends JournalData
{
    use TerminalSubagentStartDataBuilder;

    /**
     * @param  string  $session  the run its hooks and tools report to
     * @param  string  $token  the key they report with
     * @param  string  $driver
     * @param  string  $driverLabel
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $skipFlag  the driver's own flag to skip its permission questions; blank when it keeps them
     * @param  string  $branch  the branch of its own copy of the project; blank to work in the folder of its parent
     * @param  string  $startBranch  the branch its parent works on, from which a new copy starts; blank when nobody knows it
     * @param  string  $previousRun  the run whose session it goes on with; blank for a new one
     * @param  Option<string>  $loginKey  the key with which its launcher alone gets the login of its account
     * @param  Option<string>  $webFlag  the driver's own flag to go without its web tools; none when it opens web pages
     */
    public function __construct(
        public readonly string $session,
        public readonly string $token,
        public readonly string $driver,
        public readonly string $driverLabel,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $skipFlag,
        public readonly string $branch,
        public readonly string $startBranch,
        public readonly string $previousRun,
        #[SensitiveParameter]
        public readonly Option $loginKey,
        public readonly Option $webFlag = new None(),
    ) {}

    /**
     * The same start with the driver's flag to go without its web tools; with none it opens web pages.
     *
     * @param  Option<string>  $webFlag
     */
    public function withWebFlag(Option $webFlag): self
    {
        return clone ($this, ['webFlag' => $webFlag]);
    }
}
