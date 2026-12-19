<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NullOptions;

use App\Engine\Options\Option;
use App\Engine\Options\None;
/**
 * Reads parcels.
 */
final class ParcelReader
{
    /**
     * A copy of the parcel with its note and no weight.
     */
    public function copyOf(ParcelData $parcel): ParcelData
    {
        return ParcelData::from(['name' => $parcel->name, 'note' => $parcel->note]);
    }

    /**
     * The length of the note, 0 for none.
     */
    public function noteLengthOf(ParcelData $parcel): int
    {
        $note = $this->noteOf($parcel);

        if ($note->isEmpty()) {
            return 0;
        }

        return strlen($note->get());
    }

    /**
     * The note of a parcel that has a weight.
     *
     * @return Option<string>
     */
    private function noteOf(ParcelData $parcel): Option
    {
        if ($parcel->weight->isDefined() && $parcel->weight->get() > 10) {
            return $parcel->note;
        }

        return new None();
    }
}
