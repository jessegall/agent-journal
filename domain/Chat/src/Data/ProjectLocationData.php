<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project an agent works in, as a page names it: its name and its address.
 */
#[TypeScript]
final class ProjectLocationData extends JournalData
{
    /**
     * @param  string  $value  the value of its choice on the page of a new chat
     * @param  string  $label
     * @param  string  $href
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $href,
    ) {}
}
