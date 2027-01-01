<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the page a record reference points to, so a record about another one can open it.
 */
#[Scoped]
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
        return $this->records->findRecord($record)
            ->flatMap(self::addressedOf(...))
            ->map(self::openActionOfRecord(...));
    }

    /**
     * The record as one with a page of its own; none for any other.
     *
     * @param  Model  $record
     * @return Option<AddressedRecord>
     */
    private static function addressedOf(Model $record): Option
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
