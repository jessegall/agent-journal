<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Another way to start a chat than with a message: a button that opens a dialog.
 */
#[TypeScript]
final class NewChatEntryData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly Icon $icon,
        public readonly DialogReferenceData $dialog,
    ) {}
}
