<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\InstallationUpdateStep;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The updater's last update, as it wrote it for the update bar: the commit and its subject, the step it reached, when
 * it started and last changed, and the commit installed before it.
 */
#[TypeScript]
final class InstallationUpdateData extends Data
{
    public function __construct(
        public readonly string $commit,
        public readonly string $subject,
        public readonly InstallationUpdateStep $step,
        public readonly string $startedAt,
        public readonly string $changedAt,
        public readonly string $installedCommit,
    ) {}
}
