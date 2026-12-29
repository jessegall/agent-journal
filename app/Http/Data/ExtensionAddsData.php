<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One type of addition of a version, with how many and which; a long list folds its names after the first ones.
 */
#[TypeScript]
final class ExtensionAddsData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $what
     * @param  int  $count
     * @param  list<string>  $folded  the names behind the button
     * @param  string  $moreLabel
     * @param  string  $fewerLabel
     */
    public function __construct(
        public readonly string $name,
        public readonly string $what,
        public readonly int $count,
        public readonly array $folded,
        public readonly string $moreLabel,
        public readonly string $fewerLabel,
    ) {}
}
