<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Integrations\Models\IntegrationAccount;
use PhpOption\None;

/**
 * Finds the integration accounts whose login holds the words.
 */
final readonly class IntegrationSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $accounts = IntegrationAccount::query()->containingWords($words)->limit($limit)->get();

        return array_values($accounts->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for an account.
     */
    private static function hitOf(IntegrationAccount $account): SearchHit
    {
        $name = "#{$account->number} {$account->provider->label()}";
        $title = $account->login->map(static fn (string $login): string => "{$name} {$login}")->getOrElse($name);
        $address = route('integrations.show', $account->id);
        $record = RecordReference::of($account);

        return new SearchHit(
            $record,
            $title,
            None::create(),
            $address,
        );
    }
}
