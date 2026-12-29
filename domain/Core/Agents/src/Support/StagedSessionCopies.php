<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Data\Contracts\StagedData;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Override;

/**
 * The sessions of agents copied to the account they are about to move to, before the move's transaction.
 */
final class StagedSessionCopies implements StagedData
{
    /**
     * The accounts whose sessions are copied; none before.
     *
     * @var Option<list<string>>
     */
    private Option $copied;

    /**
     * @param  LoginFileWriter  $logins
     * @param  Closure(): list<string>  $previousIds  the accounts the agents run on now
     * @param  string  $accountId
     */
    public function __construct(
        private readonly LoginFileWriter $logins,
        private readonly Closure $previousIds,
        private readonly string $accountId,
    ) {
        $this->copied = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stage(): void
    {
        if ($this->copied->isDefined()) {
            return;
        }

        $previousIds = ($this->previousIds)();

        foreach ($previousIds as $previousId) {
            $this->logins->copySessions($previousId, $this->accountId);
        }

        $this->copied = new Some($previousIds);
    }

    /**
     * Whether the sessions of the account were copied.
     */
    public function hasCopied(string $previousId): bool
    {
        return in_array($previousId, $this->copied->getOrElse([]), true);
    }

    /**
     * {@inheritDoc}
     *
     * A copy of a session stays, as the account may hold its own under the same name.
     */
    #[Override]
    public function dropStaged(): void {}
}
