<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $change  added or removed; none for a line that stayed
     */
    public function __construct(
        public readonly string $text,
        public readonly string $type,
        public readonly Option $change,
    ) {}
}
