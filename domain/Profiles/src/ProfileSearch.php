<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the profile records whose name holds the words.
 *
 * @extends RecordSearch<Profile>
 */
final readonly class ProfileSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Profile::query()->offered()->containingWords($words);
    }

    /**
     * @param  Profile  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'profiles.show', "#{$record->number} {$record->name}");
    }
}
