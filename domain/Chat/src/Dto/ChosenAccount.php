<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The account an agent runs on, with the program, model and effort it uses there.
 */
final class ChosenAccount extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly AccountProvider $program,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The account with its program's everyday model, at the lowest effort.
     */
    public static function fromAccount(Account $account): self
    {
        $model = $account->everydayModel();
        $effort = $account->lowestEffort();

        return new self($account->id, $account->provider, $model->key(), $effort->key());
    }

    /**
     * The profile's values with what the agent runs: the program, model and effort.
     *
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public function profileWith(array $profile): array
    {
        return [
            ...$profile,
            'program' => $this->program,
            'model' => $this->model,
            'effort' => $this->effort,
        ];
    }
}
