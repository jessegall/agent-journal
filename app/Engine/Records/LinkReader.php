<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Records\Models\Link;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The links between records: what a page or a tool reads.
 */
#[Scoped]
#[ReadsWholeTable('the links between records given by their ids alone, whatever their sort', ['record_links'])]
final readonly class LinkReader implements Contracts\LinkReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjectsOf(RecordReference $record): array
    {
        return Link::query()
            ->startingAt($record)
            ->oldest('id')
            ->get()
            ->map(static fn (Link $link): RecordReference => $link->endBeside($record))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjectsOfAll(string $class, array $ids): array
    {
        $subjects = [];

        if ($ids === []) {
            return $subjects;
        }

        foreach (Link::query()->startingAtAny(new $class()->getMorphClass(), $ids)->oldest('id')->get() as $link) {
            $subjects[$link->source_id][] = $link->target();
        }

        return $subjects;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idsWithSubject(RecordReference $subject, string $class): array
    {
        return Link::query()
            ->endingAt($subject, new $class()->getMorphClass())
            ->oldest('id')
            ->inParts()
            ->collect()
            ->map(static fn (Link $link): string => $link->source_id)
            ->values()
            ->all();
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
    public function newestIdsLinkedTo(RecordReference $record, string $class, int $limit): array
    {
        return Link::query()
            ->joiningType($record, new $class()->getMorphClass())
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(static fn (Link $link): string => $link->endBeside($record)->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepLinkedTo(Builder $query, RecordReference $record): void
    {
        $type = $query->getModel()->getMorphClass();
        $outward = Link::query()->startingAt($record)->where('target_type', $type)->select('target_id');
        $inward = Link::query()->endingAt($record, $type)->select('source_id');

        $query->whereIn('id', $outward)->orWhereIn('id', $inward);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idsLinkedToAny(string $type, array $ids, string $class): array
    {
        $morphClass = new $type()->getMorphClass();

        return Link::query()
            ->joiningAny($morphClass, $ids, new $class()->getMorphClass())
            ->lazyById(QueryLimit::RECORD_LIMIT)
            ->map(static fn (Link $link): string => $link->endOutside($morphClass, $ids)->id)
            ->collect()
            ->unique()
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkedAmong(array $records, array $others): array
    {
        if ($records === [] || $others === []) {
            return [];
        }

        $links = Link::query()->amongIds(array_column($records, 'id'), array_column($others, 'id'))->get();
        $linked = [];

        foreach ($links as $link) {
            $source = $link->source()->toText();
            $target = $link->target()->toText();

            $linked[$source][] = $target;
            $linked[$target][] = $source;
        }

        return $linked;
    }
}
