<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;
use Illuminate\Database\Eloquent\Collection;

/**
 * The links between records: what a page or a tool reads.
 */
interface LinkReader
{
    /**
     * Every link that touches the record, either way round.
     *
     * @param  RecordReference  $record
     * @return Collection<int, Link>
     */
    public function of(RecordReference $record): Collection;

    /**
     * The ids of the records of the class that are linked to the record, either way round, in the order of their links.
     *
     * @param  RecordReference  $record
     * @param  class-string<RootModel>  $class
     * @return list<string>
     */
    public function idsLinkedTo(RecordReference $record, string $class): array;

    /**
     * Whether a link joins the two records, either way round.
     */
    public function isLinked(RecordReference $one, RecordReference $different): bool;
}
