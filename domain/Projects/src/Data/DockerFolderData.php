<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One folder of a project as its Docker shows it: which folder, whether its Docker runs, and when an agent last used
 * it.
 */
#[TypeScript]
final class DockerFolderData extends JournalData
{
    public function __construct(
        public readonly string $heading,
        public readonly string $stateLabel,
        public readonly string $state,
        public readonly string $lastUsedLabel,
        public readonly string $lastUsed,
    ) {}
}
