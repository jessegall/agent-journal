<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The switch in the head of a section of a project's page: whether it is on, in words too, and the action that turns it.
 */
#[TypeScript]
final class ProjectSwitchData extends JournalData
{
    public function __construct(
        public readonly bool $isOn,
        public readonly string $word,
        public readonly PageActionData $action,
    ) {}
}
