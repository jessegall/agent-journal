<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A rule as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RuleResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
    ) {}

    /**
     * What the user reads once the rule is created.
     */
    public function createdNotice(): string
    {
        return "Rule {$this->number} created.";
    }

    /**
     * The notice that says where the rule now stands.
     */
    public function statusNotice(): string
    {
        return "Rule {$this->number}: {$this->status->label()}.";
    }

    /**
     * The notice that says the rule is gone.
     */
    public function removedNotice(): string
    {
        return "Rule {$this->number} removed.";
    }
}
