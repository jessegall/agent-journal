<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit as an image or the catalogue shows it: its key, its name, the commands of its tools, its tools, whether it
 * was made here, and whether the open image holds it.
 */
#[TypeScript]
final class ImageToolkitData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $commands
     * @param  list<ImageToolData>  $tools
     * @param  bool  $isCustom
     * @param  bool  $isAdded
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $commands,
        #[DataCollectionOf(ImageToolData::class)]
        public readonly array $tools,
        public readonly bool $isCustom,
        public readonly bool $isAdded,
    ) {}
}
