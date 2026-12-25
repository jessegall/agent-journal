<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageLinkData;
use App\Http\Data\ReaderSectionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The records of one sort with a tag: the newest of them, and the way to all when there are more.
 */
#[TypeScript]
final class TagGroupData extends JournalData
{
    /**
     * @param  ReaderSectionData  $section
     * @param  Option<PageLinkData>  $all
     */
    public function __construct(public readonly ReaderSectionData $section, public readonly Option $all) {}
}
