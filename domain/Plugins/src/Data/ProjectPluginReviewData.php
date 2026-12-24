<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Domain\Plugins\Enums\ReviewTime;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Whether an agent may review the checks of a project's plugin, and the account, model, effort and time it gets, set on
 * the revision of the project's grant the owner saw.
 */
final class ProjectPluginReviewData extends CommandData
{
    public function __construct(
        public readonly bool $isAllowed,
        #[Max(26)]
        public readonly string $account,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly ReviewTime $time,
        #[Min(0)]
        public readonly int $seenRevision,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        bool $isAllowed,
        string $account,
        string $model,
        string $effort,
        ReviewTime $time,
        int $seenRevision,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
