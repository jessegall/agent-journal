<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One event trigger choice on the chat automation form.
 */
#[TypeScript]
final class ChatAutomationEventData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Icon $icon,
    ) {}
}
