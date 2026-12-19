<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

final class CreateShelfData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $room
     * @param  list<string>  $labels
     */
    public function __construct(
        #[Max(120)]
        public readonly string $title,
        public readonly Option $room = new None(),
        public readonly array $labels = [],
    ) {}

    /**
     * The shelf of a parcel, named after it.
     */
    public static function fromParcelData(ParcelData $parcel): self
    {
        return new self('Parcel');
    }
}
