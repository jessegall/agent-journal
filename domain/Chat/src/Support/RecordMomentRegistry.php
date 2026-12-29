<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Contracts\RecordMoments;
use Domain\Chat\Data\RecordMomentData;

/**
 * What the running domains show of their records in the chat they came up in.
 */
final readonly class RecordMomentRegistry
{
    public function __construct(private Journal $journal, private ReloadSignalReader $reloadSignals) {}

    /**
     * What a chat shows of the records, by the text of their reference; a record whose domain draws nothing is left out.
     *
     * @param  list<RecordReference>  $records
     * @return array<string, RecordMomentData>
     */
    public function momentsOf(array $records): array
    {
        $moments = [];

        foreach ($this->sources() as $source) {
            $model = $source->model();
            $ofModel = self::ofModel($model, $records);

            if ($ofModel === []) {
                continue;
            }

            foreach ($source->momentsOf(array_column($ofModel, 'id')) as $id => $moment) {
                $moments[RecordReference::to($model, $id)->toText()] = $moment;
            }
        }

        return $moments;
    }

    /**
     * Whether a domain draws the record itself in the chat, as a comment is drawn with the record it is on.
     */
    public function isDrawn(RecordReference $record): bool
    {
        return array_any($this->sources(), static fn (RecordMoments $source): bool => $record->isOf($source->model()));
    }

    /**
     * The broadcasts after which one of the records is drawn anew: the events its domain names, as they happen in it.
     *
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public function eventsOf(array $records): array
    {
        $events = [];

        foreach ($this->sources() as $source) {
            $ofModel = self::ofModel($source->model(), $records);

            if ($ofModel !== []) {
                $signals = $this->reloadSignals->signalsOf($source::class);

                array_push($events, ...DataResolver::broadcastNamesAt($signals, $ofModel));
            }
        }

        return $events;
    }

    /**
     * Every domain that draws its records.
     *
     * @return list<RecordMoments>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(RecordMoments::class)->make();
    }

    /**
     * The records of the model.
     *
     * @param  class-string<RootModel>  $model
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    private static function ofModel(string $model, array $records): array
    {
        return array_values(array_filter($records, static fn (RecordReference $record): bool => $record->isOf($model)));
    }
}
