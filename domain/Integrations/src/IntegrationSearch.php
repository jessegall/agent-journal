<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Finds the integration accounts whose login holds the words.
 */
final readonly class IntegrationSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        $accounts = IntegrationAccount::query()->containingWords($words)->limit($limit)->get();

        return $accounts->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for an account.
     */
    private static function hitOf(IntegrationAccount $account): SearchHit
    {
        $name = "#{$account->number} {$account->provider->label()}";
        $title = $account->login->map(static fn (string $login): string => "{$name} {$login}")->getOrElse($name);

        return SearchHit::of($account, 'integrations.show', $title);
    }
}
