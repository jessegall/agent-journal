<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionSetData;
use App\Http\Data\ReaderStateData;
use Domain\Profiles\Data\Builders\ImageDataBuilder;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageRepairData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile as its page shows it: what it is, whether agents have it, the base with the toolkits on it,
 * the build while it runs and every Save.
 */
#[TypeScript]
#[Buildable]
final class ImageData extends JournalData
{
    use ImageDataBuilder;

    /**
     * @param  string  $profileId
     * @param  string  $name
     * @param  ReaderStateData  $state
     * @param  string  $runningLine  what running agents keep; empty while none runs
     * @param  ImageStepsData|Optional  $steps  none while no build runs
     * @param  ImageRepairData|Optional  $repair  none for an image that is whole or being built
     * @param  list<ImageBlockData>  $blocks  from the top down
     * @param  string  $baseLine
     * @param  list<string>  $baseCommands
     * @param  list<ImageSaveData>  $saves  newest first
     * @param  int  $version  the version a Save is made from
     * @param  string  $saveHref
     * @param  string  $arrangeHref
     * @param  PageActionSetData  $actions  the menu in the header's corner
     * @param  Option<string>  $statusLine  what the build means for agents while it runs or after it failed; none once
     *                                      ready
     */
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $name,
        public readonly ReaderStateData $state,
        #[Present]
        public readonly string $runningLine,
        public readonly ImageStepsData|Optional $steps,
        public readonly ImageRepairData|Optional $repair,
        #[DataCollectionOf(ImageBlockData::class)]
        public readonly array $blocks,
        public readonly string $baseLine,
        public readonly array $baseCommands,
        #[DataCollectionOf(ImageSaveData::class)]
        public readonly array $saves,
        public readonly int $version,
        public readonly string $saveHref,
        public readonly string $arrangeHref,
        public readonly PageActionSetData $actions,
        public readonly Option $statusLine = new None(),
    ) {}
}
