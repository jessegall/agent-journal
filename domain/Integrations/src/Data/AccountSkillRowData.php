<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of a skill that holds this account.
 */
#[TypeScript]
final class AccountSkillRowData extends JournalData
{
    /**
     * @param  int  $position  where the row stands among those of the skill
     * @param  string  $action  the words of the action it holds
     */
    public function __construct(public readonly int $position, public readonly string $action) {}
}
