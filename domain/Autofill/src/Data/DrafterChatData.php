<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The chat a new drafter starts in: the account it runs on, with that account's cheapest model and lowest effort.
 */
final class DrafterChatData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The chat a new drafter starts in on the account: its cheapest model and lowest effort.
     */
    public static function fromAccount(Account $account): self
    {
        $provider = $account->provider;

        return self::from([
            'accountId' => $account->id,
            'model' => $provider->cheapestModel()->key(),
            'effort' => $provider->lowestEffort()->key(),
        ]);
    }
}
