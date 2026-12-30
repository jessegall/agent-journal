<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\RecordPartReader;
use Domain\Chat\Http\Requests\ChatPanelRecordRequest;
use Domain\Chat\Support\PanelItemSourceRegistry;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The reader of the record open in the panel beside a chat.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class PanelRecordReaderResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private ChatPanelRecordRequest $request,
        private RecordPartReader $parts,
        private PanelItemSourceRegistry $sources,
    ) {}

    /**
     * The record the panel reads.
     */
    public function record(): RootModel
    {
        return $this->request->record();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::of($this->request->record());
    }

    /**
     * What the record says of itself; not found when it shows nothing.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $record = $this->request->record();

        if (! $record instanceof ReadableRecord) {
            throw new NotFoundHttpException();
        }

        $reader = $this->parts->recordOf($record);
        $state = $this->sources->sourceOf($record::class)->readerStateOf($this->request->recordId());

        return $state->map($reader->withState(...))->getOrElse($reader);
    }
}
