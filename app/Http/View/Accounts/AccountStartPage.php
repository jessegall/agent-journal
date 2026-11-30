<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Contracts\AccountStarts;
use App\Accounts\Data\StartAccountData;
use App\Accounts\Exceptions\AccountStartMissing;
use App\Models\Accounts\Account;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account one start ran with, for the owner: its name as it is now, also after it was removed, its state, the
 * driver, and when the start started and ended.
 */
#[TypeScript]
final class AccountStartPage extends Data
{
    private const int MOST_USES = 200;

    public readonly Lazy|StartAccountData $start;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(AccountStarts::class)]
        public readonly AccountStarts $starts,

        // ----------[ Input ]----------

        #[Hidden]
        public readonly string $sessionId,
    ) {
        $this->start = Lazy::closure(fn () => $this->resolveStart());
    }

    // ----------[ Resolvers ]----------

    /**
     * @throws AccountStartMissing
     */
    private function resolveStart(): StartAccountData
    {
        $identity = $this->starts->accountOf($this->sessionId, Account::linkType());
        $account = Account::query()->whereKey($identity->id)->firstOrFail();

        foreach ($this->starts->history($identity, self::MOST_USES) as $use) {
            if ($use->sessionId === $this->sessionId) {
                return StartAccountData::build()->useOf($use, $account)->finish();
            }
        }

        throw AccountStartMissing::forSession($this->sessionId, Account::linkType(), 0);
    }
}
