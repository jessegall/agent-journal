<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Moments\Contracts\RecordMoments;
use App\Http\Moments\RecordMomentData;

/**
 * What the running domains show of their records in the chat they came up in.
 */
final readonly class RecordMomentRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * What a chat shows of the records, by the text of their reference; a record whose domain draws nothing is left out.
     *
     * @param  list<RecordReference>  $records
     * @return array<string, RecordMomentData>
     */
    public function momentsOf(array $records): array
    {
        $moments = [];

        foreach ($this->journal->extensions()->implementing(RecordMoments::class)->make() as $source) {
            $model = $source->model();
            $ofModel = array_filter($records, static fn (RecordReference $record): bool => $record->isOf($model));

            if ($ofModel === []) {
                continue;
            }

            foreach ($source->momentsOf(array_column($ofModel, 'id')) as $id => $moment) {
                $moments[RecordReference::to($model, $id)->toText()] = $moment;
            }
        }

        return $moments;
    }
}
