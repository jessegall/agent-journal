<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be done on the page that shares one version of an artifact.
 */
#[TypeScript]
final class ArtifactShareActionsData extends JournalData
{
    /**
     * @param  int  $version  the version the page reviews
     * @param  PageActionData  $prepare  starts a review of the version
     * @param  PageActionData  $turnOn  turns links on
     * @param  string  $issueHref  where a link is made or replaced
     * @param  string  $endHref  where the link is ended
     * @param  string  $showHref  where the open link is shown again
     * @param  PageActionData  $comments  turns comments of visitors on or off
     * @param  PageActionData  $plays  lets visitors play the link's copy, or no longer
     * @param  string  $previewHref  where a preview key of a copy is given
     */
    public function __construct(
        public readonly int $version,
        public readonly PageActionData $prepare,
        public readonly PageActionData $turnOn,
        public readonly string $issueHref,
        public readonly string $endHref,
        public readonly string $showHref,
        public readonly PageActionData $comments,
        public readonly PageActionData $plays,
        public readonly string $previewHref,
    ) {}
}
