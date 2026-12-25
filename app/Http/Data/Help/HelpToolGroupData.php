<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tools of one domain, of the journal itself or of a plugin, in the list of all tools.
 */
#[TypeScript]
final class HelpToolGroupData extends JournalData
{
    /**
     * @param  string  $key  the id of its place in the list
     * @param  string  $title
     * @param  string  $href  the address of its place in the list
     * @param  list<HelpToolLineData>  $tools
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $href,
        #[DataCollectionOf(HelpToolLineData::class)]
        public readonly array $tools,
    ) {}
}
