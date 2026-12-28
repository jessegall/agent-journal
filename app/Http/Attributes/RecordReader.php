<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Requests\RecordRequest;
use App\Http\Support\ReaderDecorator;
use Attribute;
use Illuminate\Container\Container;
use Override;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Fills a page's reader with the record its request names, as the record shows itself in the record reader, read again after
 * each event that changes the record or what a domain adds to it.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class RecordReader implements InjectsPropertyValue
{
    /**
     * @param  class-string<RecordRequest>  $request
     */
    public function __construct(public string $request) {}

    /**
     * The reader of the record the page's request names.
     *
     * @param  DataProperty  $dataProperty
     * @param  mixed  $payload
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return mixed
     */
    #[Override]
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $request = Container::getInstance()->make($this->request);

        return DataResolver::liveReadWithLateEvents(
            static fn (): RecordReaderData => self::readerOf(self::recordOf($request)),
            static fn (): array => self::eventsOf(self::recordOf($request)),
        );
    }

    /**
     * The record the request names, which shows itself in the record reader.
     */
    private static function recordOf(RecordRequest $request): ReadableRecord&RootModel
    {
        /**
         * @var ReadableRecord&RootModel $record
         */
        $record = $request->record();

        return $record;
    }

    /**
     * The broadcasts that change the reader: a group placed in records of this type only as it happens in this record,
     * so a change of another task never loads the page of this one again, and those of the other records it shows.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    private static function eventsOf(RootModel $record): array
    {
        $reference = RecordReference::of($record);

        $names = array_map(DataResolver::broadcastNameAt(?, $reference), self::reloadSignalsOf($record));
        $others = Container::getInstance()->make(ReaderDecorator::class)->reloadEvents($record);

        return array_values(array_unique([...$names, ...$others]));
    }

    /**
     * The event groups that change the record or what a domain adds to it.
     *
     * @param  RootModel  $record
     * @return list<class-string>
     */
    private static function reloadSignalsOf(RootModel $record): array
    {
        $signals = Container::getInstance()->make(ReloadSignalReader::class)->signalsOf($record::class);
        $added = Container::getInstance()->make(ReaderDecorator::class)->reloadSignals($record);

        return array_values(array_unique([...$signals, ...$added]));
    }

    /**
     * The record's reader with what the domains add to it.
     */
    private static function readerOf(ReadableRecord&RootModel $record): RecordReaderData
    {
        return Container::getInstance()->make(ReaderDecorator::class)->applyTo($record->toRecordReader(), $record);
    }

    /**
     * A value in the payload never replaces the record's reader.
     */
    #[Override]
    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }
}
