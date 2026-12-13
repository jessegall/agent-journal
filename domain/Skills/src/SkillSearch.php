<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Skills\Models\Skill;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the skill records whose name holds the words.
 *
 * @extends RecordSearch<Skill>
 */
final readonly class SkillSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Skill::query()->containingWords($words);
    }

    /**
     * @param  Skill  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'skills.show', "#{$record->number} {$record->name}");
    }
}
