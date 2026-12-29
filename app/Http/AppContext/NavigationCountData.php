<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The number the sidebar shows behind a page.
 */
#[TypeScript]
final class NavigationCountData extends JournalData
{
    /**
     * @param  int  $count
     * @param  bool  $waitsOnViewer
     * @param  Option<string>  $hint
     */
    public function __construct(
        public readonly int $count,
        public readonly bool $waitsOnViewer,
        public readonly Option $hint = new None(),
    ) {}
}
