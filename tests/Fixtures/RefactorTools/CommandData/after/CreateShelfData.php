<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use App\Engine\Data\CommandData;

final class CreateShelfData extends CommandData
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
     * The values, checked by their rules.
     * @param string $title
     * @param string|Option<string>|null $room
     * @param list<string> $labels
     * @return static
     */
    public static function new(string $title, string|Option|null $room = null, array $labels = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The shelf of a parcel, named after it.
     */
    public static function fromParcelData(ParcelData $parcel): self
    {
        return self::new('Parcel');
    }
}
