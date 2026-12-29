<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A press that takes over a version of a design system or its rules.
 */
#[TypeScript]
final class SystemActionData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $href
     * @param  int  $version
     * @param  Option<string>  $note
     */
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly int $version,
        public readonly Option $note,
    ) {}
}
