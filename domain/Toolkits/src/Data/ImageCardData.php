<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderStateData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile as a small card: the toolkits stacked on its base, its state and the way to it.
 */
#[TypeScript]
final class ImageCardData extends JournalData
{
    /**
     * @param  string  $profileId
     * @param  string  $name
     * @param  string  $href
     * @param  ReaderStateData  $state
     * @param  list<string>  $toolkits  their names, the top of the stack first
     * @param  string  $bareLine  what stands in their place when there are none
     * @param  string  $baseLine
     * @param  string  $description  the whole card in one line, for who does not see it
     */
    public function __construct(
        public readonly string $profileId,
        public readonly string $name,
        public readonly string $href,
        public readonly ReaderStateData $state,
        public readonly array $toolkits,
        public readonly string $bareLine,
        public readonly string $baseLine,
        public readonly string $description,
    ) {}
}
