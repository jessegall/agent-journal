<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Chat\Http\Requests\ChatDockItemRequest;
use Illuminate\Database\Eloquent\Model;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The reader of the record a card docked in the chat stands for.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class DockedRecordReaderResolver implements PageResolver
{
    public function __construct(private ChatDockItemRequest $request, private RecordTypeRegistry $records) {}

    /**
     * The docked record as its reader shows it; not found when the record is gone.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $record = RecordReference::fromText($this->request->record()->record);

        return $this->readerOf($record)->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The reader of the record; none for a record that is gone or shows no reader.
     *
     * @param  RecordReference  $record
     * @return Option<RecordReaderData>
     */
    private function readerOf(RecordReference $record): Option
    {
        return $this->records->findRecord($record)
            ->flatMap(self::readableOf(...))
            ->map(static fn (ReadableRecord $readable): RecordReaderData => $readable->toRecordReader());
    }

    /**
     * The record as one that shows a reader; none for any other.
     *
     * @param  Model  $record
     * @return Option<ReadableRecord>
     */
    private static function readableOf(Model $record): Option
    {
        if ($record instanceof ReadableRecord) {
            return new Some($record);
        }

        return None::create();
    }
}
