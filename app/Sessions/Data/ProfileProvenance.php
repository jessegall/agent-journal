<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Sessions\Enums\PolicyOriginType;
use App\Sessions\Exceptions\ProfileFieldUnknown;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where a revision's effective start policy came from: the hash of the activated configuration it was compiled from,
 * and the origin of each effective field.
 */
#[MapName(SnakeCaseMapper::class)]
final class ProfileProvenance extends Data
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
     * Where a profile base's own start comes from: the digest of its key, with no origin of its own.
     */
    public static function ofBase(ProfileBase $base): self
    {
        $digest = hash('sha256', $base->key->key);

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
