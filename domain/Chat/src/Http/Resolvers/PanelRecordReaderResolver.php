<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Chat\Http\Requests\ChatPanelRecordRequest;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The reader of the record open in the panel beside a chat.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class PanelRecordReaderResolver implements PageResolver
{
    public function __construct(private ChatPanelRecordRequest $request) {}

    /**
     * The record as its reader shows it; not found when it shows none.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $record = $this->request->record();

        if (! $record instanceof ReadableRecord) {
            throw new NotFoundHttpException();
        }

        return $record->toRecordReader();
    }
}
