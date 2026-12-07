<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;

final class ContainerReference extends Data implements RoutineData
{
    public function __construct(
        #[ExternalId('Docker')]
        public readonly string $id,
        public readonly StoredContainerStart $start,
        public readonly string|null $createdBy = null,
    ) {}

    public static function adopted(string $id, StoredContainerStart $start): self
    {
        return self::from(['id' => $id, 'start' => $start, 'createdBy' => null]);
    }

    public function digest(): string
    {
        return $this->start->digest();
    }
}
