<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat the viewer can name as a source or destination.
 */
#[TypeScript]
final class ChatAutomationPlaceData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  string  $place  the chat, as an automation names the record it stands in
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $place,
    ) {}
}
