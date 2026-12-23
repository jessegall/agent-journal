<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something an automation can do, as the form offers it.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationActionData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  bool  $needsText  whether it does nothing without a text
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly bool $needsText,
    ) {}
}
