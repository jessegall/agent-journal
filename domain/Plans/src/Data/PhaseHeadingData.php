<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Models\Phase;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One phase heading of a plan's outline: its number, title and revision, its task counts from the tallies, and
 * whether it is the plan's current phase. Its tasks are read page by page when it is opened.
 *
 * @deprecated
 */
#[TypeScript]
final class PhaseHeadingData extends Data
{
    use IncludesTaskCounts;

    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly int $revision,
        #[Hidden]
        public readonly PlanProgress $progress,
        public readonly bool $isCurrent,
    ) {}

    public static function ofPhase(Phase $phase, int|null $currentPhase = null): self
    {
        $phaseResource = $phase->asResource();

        return new self(
            (string) $phaseResource->number,
            $phaseResource->title,
            $phaseResource->revision,
            $phaseResource->progress,
            $phaseResource->number === $currentPhase,
        );
    }
}
