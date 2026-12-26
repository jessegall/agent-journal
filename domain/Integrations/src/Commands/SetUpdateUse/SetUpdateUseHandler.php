<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\SetUpdateUse;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\SetUpdateUseData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(SetUpdateUseCommand::class)]
final readonly class SetUpdateUseHandler extends CommandHandler
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Keeps what an owner of the journal chose for their own account.
     */
    public function handle(IntegrationAccount $account, Actor $actor, SetUpdateUseData $data): IntegrationAccount
    {
        throw_unless($this->owners->includes($actor), IntegrationAccountRefused::unavailable());

        $account->setUpdateUse($actor, $data);

        return $account;
    }
}
