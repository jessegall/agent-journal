<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\ImageOperation;
use Carbon\CarbonImmutable;

/**
 * Builds a ImageChange one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ImageChangeBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'operation',
        'installation',
        'machine',
        'platform',
        'key',
        'generation',
        'expiresAt',
    ];

    /**
     * The builder with the operation set.
     *
     * @param  ImageOperation  $operation
     * @return self
     */
    public function operation(ImageOperation $operation): self
    {
        return $this->with('operation', $operation);
    }

    /**
     * The builder with the installation set.
     *
     * @param  string  $installation
     * @return self
     */
    public function installation(string $installation): self
    {
        return $this->with('installation', $installation);
    }

    /**
     * The builder with the machine set.
     *
     * @param  string  $machine
     * @return self
     */
    public function machine(string $machine): self
    {
        return $this->with('machine', $machine);
    }

    /**
     * The builder with the platform set.
     *
     * @param  string  $platform
     * @return self
     */
    public function platform(string $platform): self
    {
        return $this->with('platform', $platform);
    }

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the generation set.
     *
     * @param  int  $generation
     * @return self
     */
    public function generation(int $generation): self
    {
        return $this->with('generation', $generation);
    }

    /**
     * The builder with the expires at set.
     *
     * @param  CarbonImmutable  $expiresAt
     * @return self
     */
    public function expiresAt(CarbonImmutable $expiresAt): self
    {
        return $this->with('expiresAt', $expiresAt);
    }

    /**
     * The builder with the image digest set.
     *
     * @param  Option<string>|string  $imageDigest
     * @return self
     */
    public function imageDigest(mixed $imageDigest): self
    {
        return $this->with('imageDigest', $imageDigest);
    }

    /**
     * The builder with the use key set.
     *
     * @param  Option<string>|string  $useKey
     * @return self
     */
    public function useKey(mixed $useKey): self
    {
        return $this->with('useKey', $useKey);
    }

    /**
     * The builder with the owner hash set.
     *
     * @param  Option<string>|string  $ownerHash
     * @return self
     */
    public function ownerHash(mixed $ownerHash): self
    {
        return $this->with('ownerHash', $ownerHash);
    }

    /**
     * The builder with the tag set.
     *
     * @param  Option<string>|string  $tag
     * @return self
     */
    public function tag(mixed $tag): self
    {
        return $this->with('tag', $tag);
    }

    /**
     * The builder with the name set.
     *
     * @param  Option<string>|string  $name
     * @return self
     */
    public function name(mixed $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The ImageChange of the values set; refused while a required value is missing.
     *
     * @return ImageChange
     *
     * @throws BuildIncomplete
     */
    public function build(): ImageChange
    {
        return $this->built(ImageChange::class, self::REQUIRED);
    }
}
