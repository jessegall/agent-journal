<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of a message that a chat draws as a link to the place it names.
 */
#[TypeScript]
final class WrittenPlaceData extends JournalData
{
    /**
     * @param  string  $line  the line as it stands in the message
     * @param  string  $label
     * @param  string  $href
     */
    public function __construct(
        public readonly string $line,
        public readonly string $label,
        public readonly string $href,
    ) {}
}
