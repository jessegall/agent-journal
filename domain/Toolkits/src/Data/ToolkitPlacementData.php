<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an open toolkit can go: its block and every image; no block for a tool, an install step or a toolkit that is in
 * the base already.
 */
#[TypeScript]
final class ToolkitPlacementData extends JournalData
{
    /**
     * @param  ImageBlockData|Optional  $block
     * @param  list<ImageChoiceData>  $images
     */
    public function __construct(
        public readonly ImageBlockData|Optional $block,
        #[DataCollectionOf(ImageChoiceData::class)]
        public readonly array $images,
    ) {}
}
