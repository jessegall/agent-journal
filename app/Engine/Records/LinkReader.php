<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Models\Link;
use Illuminate\Database\Eloquent\Collection;

/**
 * The links between records: what a page or a tool reads.
 */
final readonly class LinkReader
{
    /**
     * Every link that touches the record, either way round.
     *
     * @param  RecordReference  $record
     * @return Collection<int, Link>
     */
    public function of(RecordReference $record): Collection
    {
        return Link::query()->forRecord($record)->get();
    }

    /**
     * The ids of the records of the class that are linked to the record, either way round, in the order of their links.
     *
     * @param  RecordReference  $record
     * @param  class-string<RootModel>  $class
     * @return list<string>
     */
    public function idsLinkedTo(RecordReference $record, string $class): array
    {
        return Link::query()
            ->joiningType($record, new $class()->getMorphClass())
            ->oldest('id')
            ->get()
            ->map(static fn (Link $link): string => $link->endBeside($record)->id)
            ->values()
            ->all();
    }

    /**
     * Whether a link joins the two records, either way round.
     */
    public function isLinked(RecordReference $one, RecordReference $different): bool
    {
        return Link::query()->between($one, $different)->exists();
    }
}
