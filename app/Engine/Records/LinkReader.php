<?php

declare(strict_types=1);

namespace App\Engine\Records;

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
}
