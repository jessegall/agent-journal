<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A change of an image that is not saved yet, as the server reviewed it: its blocks, what Save adds and takes away, and
 * what stands in its way.
 */
#[TypeScript]
final class ImageDraftData extends JournalData
{
    /**
     * @param  list<string>  $chosen  the pins it reviewed, from the top down
     * @param  list<ImageBlockData>  $blocks
     * @param  list<string>  $added  the commands agents get with it
     * @param  list<string>  $removed  the commands agents lose with it
     * @param  string  $problem  why it cannot be saved; empty when it can
     * @param  string  $preview  the fingerprint Save sends back
     */
    public function __construct(
        public readonly array $chosen,
        #[DataCollectionOf(ImageBlockData::class)]
        public readonly array $blocks,
        public readonly array $added,
        public readonly array $removed,
        public readonly string $problem,
        public readonly string $preview,
    ) {}
}
