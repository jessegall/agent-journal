<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonInterface;
use Domain\Toolkits\Data\ImageBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One Save of an image: its number with the toolkits it held, when and by whom, and whether the image is that Save now.
 */
#[TypeScript]
final class ImageSaveData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $title
     * @param  CarbonInterface  $savedAt
     * @param  string  $savedBy
     * @param  bool  $isInUse
     * @param  list<ImageBlockData>  $blocks  the toolkits it held, to put them back
     */
    public function __construct(
        public readonly int $number,
        public readonly string $title,
        public readonly CarbonInterface $savedAt,
        public readonly string $savedBy,
        public readonly bool $isInUse,
        #[DataCollectionOf(ImageBlockData::class)]
        public readonly array $blocks,
    ) {}
}
