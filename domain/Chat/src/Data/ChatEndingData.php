<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a shared chat ended, with the way to start a new one. It stands in place of the message box.
 */
#[TypeScript]
final class ChatEndingData extends JournalData
{
    /**
     * @param  string  $text  such as that someone left
     * @param  Option<string>  $at  when, in ISO 8601; none when the text says it all
     * @param  string  $actionLabel
     * @param  DialogReferenceData  $dialog  the dialog that starts a new one
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $at,
        public readonly string $actionLabel,
        public readonly DialogReferenceData $dialog,
    ) {}
}
