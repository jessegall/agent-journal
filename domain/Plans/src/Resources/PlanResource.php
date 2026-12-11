<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A plan as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PlanResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $brief,
        public readonly PlanStatus $status,
    ) {}

    /**
     * The notice that says where the plan now stands.
     */
    public function statusNotice(): string
    {
        return "Plan {$this->number}: {$this->status->label()}.";
    }
}
