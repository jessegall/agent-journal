<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Models\Account;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The account an agent runs on, with the model and effort it uses there.
 */
final class ChosenAccount extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The account with the model, at its provider's lowest effort.
     */
    public static function withModel(Account $account, string $model): self
    {
        return new self($account->id, $model, $account->provider->lowestEffort()->key());
    }
}
