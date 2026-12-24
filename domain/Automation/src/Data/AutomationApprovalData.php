<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something an automation an agent made does beyond its chat, which the user of that agent approves first.
 */
#[TypeScript]
final class AutomationApprovalData extends JournalData
{
    /**
     * @param  Icon  $icon
     * @param  string  $title  what it does, such as that it runs a command
     * @param  string  $line  where, such as the project the command runs in
     */
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $line,
    ) {}

    /**
     * What it does, and where.
     */
    public static function new(Icon $icon, string $title, string $line): self
    {
        return self::from(get_defined_vars());
    }
}
