<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Docker\Dtos\Mount;
use App\Docker\Enums\MountType;
use Spatie\LaravelData\Data;

final class StoredMount extends Data implements RoutineData
{
    public function __construct(
        public readonly string $source,
        public readonly string $target,
        public readonly bool $isReadOnly,
        public readonly MountType $type,
    ) {}

    public static function fromMount(Mount $mount): self
    {
        return self::from(get_object_vars($mount));
    }

    public function transport(): Mount
    {
        return new Mount($this->source, $this->target, $this->isReadOnly, $this->type);
    }
}
