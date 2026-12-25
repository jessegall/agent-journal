<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool that is not there any more: the name that was asked for, where all tools are, and those whose name is closest.
 */
#[TypeScript]
final class MissingToolData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $listHref
     * @param  list<HelpToolLineData>  $similar
     */
    public function __construct(
        public readonly string $name,
        public readonly string $listHref,
        #[DataCollectionOf(HelpToolLineData::class)]
        public readonly array $similar,
    ) {}
}
