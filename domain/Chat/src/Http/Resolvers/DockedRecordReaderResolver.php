<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\Contracts\ReadableRecordReader;
use Domain\Chat\Http\Requests\ChatDockItemRequest;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The reader of the record a card docked in the chat stands for.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class DockedRecordReaderResolver implements PageResolver
{
    public function __construct(private ChatDockItemRequest $request, private ReadableRecordReader $readers) {}

    /**
     * The docked record as its reader shows it; not found when the record is gone.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $record = RecordReference::fromText($this->request->record()->record);

        return $this->readers->readerOf($record)->getOrThrow(new NotFoundHttpException());
    }
}
