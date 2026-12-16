<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of every profile, with the words that say what an image is.
 */
#[TypeScript]
final class ImageOverviewData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line
     * @param  list<ImageCardData>  $images
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(ImageCardData::class)]
        public readonly array $images,
    ) {}
}
