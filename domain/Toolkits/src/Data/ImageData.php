<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderStateData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile as its page shows it: what it is, whether agents have it, the base with the toolkits on it,
 * the build while it runs and every Save.
 */
#[TypeScript]
final class ImageData extends JournalData
{
    /**
     * @param  string  $profileId
     * @param  string  $name
     * @param  string  $meta
     * @param  ReaderStateData  $state
     * @param  string  $sentence  whether new agents have this, and what running ones keep
     * @param  ImageStepsData|Optional  $steps  none while no build runs
     * @param  ImageRepairData|Optional  $repair  none for an image that is whole or being built
     * @param  list<ImageBlockData>  $blocks  from the top down
     * @param  string  $baseLine
     * @param  list<string>  $baseCommands
     * @param  list<ImageSaveData>  $saves  newest first
     * @param  int  $version  the version a Save is made from
     * @param  string  $saveHref
     * @param  string  $arrangeHref
     */
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $name,
        public readonly string $meta,
        public readonly ReaderStateData $state,
        public readonly string $sentence,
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
    ) {}
}
