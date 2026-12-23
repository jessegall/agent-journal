<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The addresses an agent requests for a profile, and why.
 */
final class RequestAddressesData extends CommandData
{
    /**
     * @param  list<ProfileAddressData>  $addresses
     * @param  string  $reason
     */
    public function __construct(
        #[DataCollectionOf(ProfileAddressData::class)]
        public readonly array $addresses,
        #[Trimmed]
        #[Filled, Max(500)]
        public readonly string $reason,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<ProfileAddressData>  $addresses
     * @param  string  $reason
     * @return static
     */
    public static function new(array $addresses, string $reason): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
