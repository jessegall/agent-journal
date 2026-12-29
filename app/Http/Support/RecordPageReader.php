<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Requests\RecordRequest;
use Override;

/**
 * Gives the requested record's view with its actions and additional values.
 *
 * @implements PageReader<RecordReaderData>
 */
readonly class RecordPageReader implements PageReader
{
    public function __construct(
        private RecordRequest $request,
        private ReloadSignalReader $signals,
        private ReaderDecorator $decorator,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function read(): RecordReaderData
    {
        $record = $this->record();
        $view = $record->toRecordReader();

        return $this->decorator->applyTo($view, $record);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function reloadSignals(): array
    {
        $record = $this->record();
        $place = RecordReference::of($record);
        $declared = $this->signals->signalsOf($record::class);
        $added = $this->decorator->reloadSignals($record);
        $groups = array_values(array_unique([...$declared, ...$added]));
        $names = array_map(DataResolver::broadcastNameAt(?, $place), $groups);
        $others = $this->decorator->reloadEvents($record);
        $events = array_values(array_unique([...$names, ...$others]));

        return array_map(static fn (string $event): array => ['broadcastName' => $event], $events);
    }

    /**
     * Gives the readable record selected by the request.
     */
    private function record(): ReadableRecord&RootModel
    {
        /**
         * @var ReadableRecord&RootModel $record
         */
        $record = $this->request->record();

        return $record;
    }
}
