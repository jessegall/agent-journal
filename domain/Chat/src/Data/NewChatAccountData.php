<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account a new chat's agent may run on: its name, its provider's mark, and the models and efforts it offers, the
 * defaults first.
 */
#[TypeScript]
final class NewChatAccountData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  DriverMarkData  $mark
     * @param  list<string>  $models
     * @param  list<string>  $efforts
     * @param  string  $defaultEffort  the effort a new chat starts on
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly DriverMarkData $mark,
        public readonly array $models,
        public readonly array $efforts,
        public readonly string $defaultEffort,
    ) {}

    /**
     * The choice of an account, with its provider's models and efforts.
     */
    public static function fromAccount(Account $account): self
    {
        $provider = $account->provider;
        $mark = $provider->mark();
        $models = $provider->modelKeys();
        $efforts = $provider->effortKeys();
        $defaultEffort = $provider->defaultEffort()->key();

        return new self(
            $account->id,
            $account->label,
            $mark,
            $models,
            $efforts,
            $defaultEffort,
        );
    }
}
