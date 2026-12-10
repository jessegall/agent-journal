<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Models\Support\Exceptions\RelatedResourceMissing;
use Spatie\LaravelData\Resource;

/**
 * A single relation of a resource: the related model's resource when the model loaded it, empty when it did not. It
 * is always there, so it is asked without an instanceof check, and an empty one is left out of what is sent.
 *
 * @template-covariant TResource of Resource = never
 *
 * @deprecated
 */
final readonly class RelatedResource
{
    /**
     * @param  TResource|null  $resource
     */
    public function __construct(public Resource|null $resource = null) {}

    /**
     * @template TOf of Resource
     *
     * @param  TOf  $resource
     * @return self<TOf>
     */
    public static function of(Resource $resource): self
    {
        return new self($resource);
    }

    public function exists(): bool
    {
        return $this->resource !== null;
    }

    public function doesNotExist(): bool
    {
        return ! $this->exists();
    }

    /**
     * @return TResource
     *
     * @throws RelatedResourceMissing
     */
    public function resolve(): Resource
    {
        return $this->resource ?? throw RelatedResourceMissing::create();
    }
}
