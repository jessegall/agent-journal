<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Sessions\Enums\PolicyOriginType;
use App\Deprecated\Sessions\Exceptions\ProfileFieldUnknown;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Sessions\Data\FieldOrigin;

/**
 * Where a revision's effective start policy came from: the hash of the activated configuration it was compiled from,
 * and the origin of each effective field.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileOrigin extends Data
{
    /**
     * @param  list<FieldOrigin>  $origins
     */
    public function __construct(
        public readonly string $configurationDigest,
        #[DataCollectionOf(FieldOrigin::class)]
        public readonly array $origins,
    ) {}

    /**
     * Where the start of an agent no profile changes comes from: the digest of the defaults, with no origin of its own.
     */
    public static function defaults(): self
    {
        $digest = hash('sha256', 'defaults');

        return new self($digest, []);
    }

    /**
     * Where the named field came from.
     *
     * @throws ProfileFieldUnknown
     */
    public function originOf(string $field): PolicyOriginType
    {
        foreach ($this->origins as $origin) {
            if ($this->hasField($origin, $field)) {
                return $origin->origin;
            }
        }

        throw ProfileFieldUnknown::named($field);
    }

    private function hasField(FieldOrigin $origin, string $field): bool
    {
        return $origin->field === $field;
    }
}
