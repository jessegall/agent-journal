<?php

declare(strict_types=1);

namespace App\Http\Pages\Readers;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\AddressedRecord;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the page a record reference points to, so a record about another one can open it.
 */
final readonly class RecordAddressReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The action that opens the record the reference points to; none for a record that is gone or has no page.
     *
     * @param  RecordReference  $record
     * @return Option<PageActionData>
     */
    public function openActionOf(RecordReference $record): Option
    {
        return $this->records->findClassOf($record->type)
            ->flatMap(static fn (string $class): Option => $class::query()->whereKey($record->id)->option())
            ->flatMap(self::addressedOf(...))
            ->map(self::openActionOfRecord(...));
    }

    /**
     * The record as one with a page of its own; none for any other.
     *
     * @param  RootModel  $record
     * @return Option<AddressedRecord>
     */
    private static function addressedOf(RootModel $record): Option
    {
        if ($record instanceof AddressedRecord) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * The action that opens the record's page.
     */
    private static function openActionOfRecord(AddressedRecord $record): PageActionData
    {
        return PageActionData::visit($record->openLabel(), $record->address());
    }
}
