<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\View\SequenceRow;
use Domain\Sequences\Models\Sequence;

/**
 * The newest sequences, as the Sequences page lists them.
 *
 * @extends Resolver<list<SequenceRow>>
 */
final class NewestSequencesResolver extends Resolver
{
    private const int LIST_LIMIT = 200;

    /**
     * @return list<SequenceRow>
     */
    public function resolve(): array
    {
        $sequences = Sequence::query()->newestCreatedFirst()->limit(self::LIST_LIMIT)->get()->all();

        return array_map(SequenceRow::fromSequence(...), array_values($sequences));
    }
}
