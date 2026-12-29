<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of the rules of a design system.
 */
#[TypeScript]
final class RuleLineData extends JournalData
{
    /**
     * @param  string  $text
     * @param  string  $type  heading, item or text
     * @param  string  $change  added, removed or empty
     */
    public function __construct(
        public readonly string $text,
        public readonly string $type,
        public readonly string $change,
    ) {}
}
