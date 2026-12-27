<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;

/**
 * Whether what somebody types asks for an automation.
 */
final class SentenceReadingData extends JournalData
{
    public function __construct(public readonly bool $asksForAutomation) {}
}
