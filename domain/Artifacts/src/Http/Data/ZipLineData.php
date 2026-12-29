<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of what a zip holds.
 */
#[TypeScript]
final class ZipLineData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $detail
     * @param  Option<string>  $note
     */
    public function __construct(
        public readonly string $title,
        public readonly string $detail,
        public readonly Option $note,
    ) {}
}
