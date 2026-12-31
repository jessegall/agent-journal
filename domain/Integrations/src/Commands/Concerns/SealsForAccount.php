<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\Concerns;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use Closure;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Seals the token of a command for the account it names, before the transaction. The handler says how in `sealedFor`.
 *
 * @template TCommand of Command
 */
trait SealsForAccount
{
    /**
     * The key sealed before the transaction.
     *
     * @param  TCommand  $command  one with the id of the account and the data with the token
     * @return StagedSeal<SealedIntegrationToken>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The token sealed for the account of the command; none when the account is gone.
     *
     * @param  TCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegrationToken>
     */
    private function sealFor(Command $command, Closure $seal): Option
    {
        return IntegrationAccount::findById($command->accountId)
            ->map($this->sealedFor(?, $command->data, $seal));
    }
}
