<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\ReaderDecorator;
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
        private ReaderDecorator $decorator,
        private PanelItemSourceRegistry $sources,
    ) {}

    /**
     * The broadcasts that change what the domains add to the record's reader, each as it happens in the record where it
     * can.
     *
     * @return list<string>
     */
    public function extensionEvents(): array
    {
        $groups = $this->decorator->reloadSignals($this->request->record());

        return array_map(DataResolver::broadcastNameAt(?, $this->place()), $groups);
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
     * The record as its reader shows it, with its actions and what the domains add to it; not found when it shows none.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $record = $this->request->record();

        if (! $record instanceof ReadableRecord) {
            throw new NotFoundHttpException();
        }

        $reader = $this->decorator->applyTo($record->toRecordReader(), $record);
        $state = $this->sources->sourceOf($record::class)->readerStateOf($this->request->recordId());

        return $state->map($reader->withState(...))->getOrElse($reader);
    }
}
