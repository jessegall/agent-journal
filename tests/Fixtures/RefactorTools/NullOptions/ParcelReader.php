<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NullOptions;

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

        if ($note === null) {
            return 0;
        }

        return strlen($note);
    }

    /**
     * The note of a parcel that has a weight.
     */
    private function noteOf(ParcelData $parcel): string|null
    {
        if ($parcel->weight !== null && $parcel->weight > 10) {
            return $parcel->note;
        }

        return null;
    }
}
