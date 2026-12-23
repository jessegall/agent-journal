<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Moments\Contracts\RecordMoments;
use App\Http\Moments\RecordMomentData;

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
                array_push($events, ...DataResolver::broadcastNamesAt(
                    $this->reloadSignals->signalsOf($source::class),
                    $ofModel,
                ));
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
