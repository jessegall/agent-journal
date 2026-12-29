<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the header of an artifact's page holds, whichever version it shows.
 */
#[TypeScript]
final class ArtifactHeadData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  int  $newest  the number of the newest version; 0 without one
     * @param  string  $newestHref
     * @param  string  $historyHref
     * @param  PageActionData  $share
     * @param  Option<string>  $commentsHref  none while nothing takes comments
     * @param  bool  $isSystem
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $contextMenu,
        public readonly int $newest,
        public readonly string $newestHref,
        public readonly string $historyHref,
        public readonly PageActionData $share,
        public readonly Option $commentsHref,
        public readonly bool $isSystem = false,
    ) {}
}
