<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Enums\ProjectAccessStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project an agent holds or the owner saved for it: the access the owner saved, the access the agent's grant
 * holds now, how far the saved access has come, and the place it names.
 */
#[TypeScript]
final class AgentProjectAccessData extends Data
{
    public function __construct(
        public readonly string $projectId,
        public readonly string $project,
        public readonly ProjectAccessSetting $desired,
        public readonly ProjectAccessSetting $effective,
        public readonly ProjectAccessStatus $status,
        // The place of the saved access, as type:source:mode; none when it is off.
        public readonly string|null $place,
        // Why applying the saved access failed; none unless it did.
        public readonly string|null $failureReason,
    ) {}
}
