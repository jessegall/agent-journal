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
     * @param  string  $hint  what can be done with an image
     * @param  string  $phoneHint  the same where nothing can be dragged
     * @param  list<ImageCardData>  $images
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly string $hint,
        public readonly string $phoneHint,
        #[DataCollectionOf(ImageCardData::class)]
        public readonly array $images,
    ) {}
}
