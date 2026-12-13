<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the integration accounts whose login holds the words.
 *
 * @extends RecordSearch<IntegrationAccount>
 */
final readonly class IntegrationSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return IntegrationAccount::query()->containingWords($words);
    }

    /**
     * @param  IntegrationAccount  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        $name = "#{$record->number} {$record->provider->label()}";
        $title = $record->login->map(static fn (string $login): string => "{$name} {$login}")->getOrElse($name);

        return SearchHit::of($record, 'integrations.show', $title);
    }
}
