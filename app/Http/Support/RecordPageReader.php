<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\RootModel;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Requests\RecordRequest;
use Override;

/**
 * Gives what the requested record says of itself; what stands around it are values of their own.
 *
 * @implements PageReader<RecordReaderData>
 */
readonly class RecordPageReader implements PageReader
{
    public function __construct(
        private RecordRequest $request,
        private RecordPartReader $parts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function read(): RecordReaderData
    {
        return $this->parts->recordOf($this->record());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function reloadSignals(): array
    {
        $events = $this->parts->ownEvents($this->record());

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
