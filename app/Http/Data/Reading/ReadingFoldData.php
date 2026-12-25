<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A piece of a reading page that is folded away under a line and opens on it.
 */
#[TypeScript]
final class ReadingFoldData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ReadingBlockData>  $blocks
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ReadingBlockData::class)]
        public readonly array $blocks,
    ) {}
}
