<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderAdditionData;
use App\Http\Enums\ReaderPart;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Adds to an integration account's reader who the account is for, so a user signing in sees whose access they give.
 */
final readonly class AccountRecipientReaderExtension implements ReaderExtension
{
    public function __construct(private ActorNameReader $names) {}

    #[Override]
    public function part(): ReaderPart
    {
        return ReaderPart::Additions;
    }

    #[Override]
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData
    {
        if (! $record->isOf(IntegrationAccount::class)) {
            return $added;
        }

        foreach (IntegrationAccount::findById($record->id) as $account) {
            $recipient = $this->names->nameOrGone($account->actor_id);

            return $added->withField(__('integrations.account.recipient'), $recipient);
        }

        return $added;
    }

    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(IntegrationAccount::class)) {
            return [IntegrationAccountEvent::class];
        }

        return [];
    }
}
