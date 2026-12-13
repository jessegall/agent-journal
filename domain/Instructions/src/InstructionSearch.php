<?php

declare(strict_types=1);

namespace Domain\Instructions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the pieces of instructions whose name holds the words.
 *
 * @extends RecordSearch<UserInstruction>
 */
final readonly class InstructionSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return UserInstruction::query()->containingWords($words);
    }

    /**
     * @param  UserInstruction  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'instructions.index', $record->name);
    }
}
