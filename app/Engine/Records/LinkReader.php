<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Records\Models\Link;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The links between records: what a page or a tool reads.
 */
final readonly class LinkReader implements Contracts\LinkReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function of(RecordReference $record): Collection
    {
        return Link::query()->forRecord($record)->get();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
     * {@inheritDoc}
     */
    #[Override]
    public function isLinked(RecordReference $one, RecordReference $different): bool
    {
        return Link::query()->between($one, $different)->exists();
    }
}
