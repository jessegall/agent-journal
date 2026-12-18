<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new image before it is made: the profiles it can be for, each leading to its image, and the base it stands on.
 */
#[TypeScript]
final class NewImageData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $profileLabel
     * @param  string  $profilePlaceholder
     * @param  string  $profileHint
     * @param  string  $listHref  where Cancel goes
     * @param  list<PageLinkData>  $profiles  the profiles without an image
     * @param  PageLinkData  $newProfile  where a profile is made when every profile has an image
     * @param  string  $baseLine
     * @param  list<string>  $baseCommands
     */
    public function __construct(
        public readonly string $title,
        public readonly string $profileLabel,
        public readonly string $profilePlaceholder,
        public readonly string $profileHint,
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $profiles,
        public readonly PageLinkData $newProfile,
        public readonly string $baseLine,
        public readonly array $baseCommands,
    ) {}
}
