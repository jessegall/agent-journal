<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the reporter is on, with what the settings switch needs to turn it on: the settings' owner, the group and
 * the revision they were read at.
 *
 * @deprecated
 */
#[TypeScript]
final class ReporterSwitchData extends Data
{
    public function __construct(
        public readonly string $owner,
        public readonly string $group,
        public readonly int $revision,
        public readonly bool $isOn,
        public readonly int|Optional $intervalHours,
    ) {}
}
