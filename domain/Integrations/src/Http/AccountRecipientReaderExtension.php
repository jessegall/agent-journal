<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Adds to an integration account's reader who the account is for, so a person signing in knows whose access they give.
 */
final readonly class AccountRecipientReaderExtension implements ReaderExtension
{
    public function __construct(private ActorNameReader $names) {}

    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! $record->isOf(IntegrationAccount::class)) {
            return $reader;
        }

        foreach (IntegrationAccount::query()->whereKey($record->id)->option() as $account) {
            $recipient = $this->names->nameOf($account->actor_id);

            return $reader->withField(__('integrations.account.recipient'), $recipient);
        }

        return $reader;
    }

    #[Override]
    public function invalidatedBy(RecordReference $record): array
    {
        if ($record->isOf(IntegrationAccount::class)) {
            return [
                IntegrationAccountEvent::class,
            ];
        }

        return [];
    }
}
