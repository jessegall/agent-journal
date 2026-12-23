<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Someone in a chat whose words an automation can wait for, as the form offers them.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationSpeakerData extends JournalData
{
    /**
     * @param  string  $value  the id of the actor
     * @param  string  $label
     */
    public function __construct(public readonly string $value, public readonly string $label) {}
}
