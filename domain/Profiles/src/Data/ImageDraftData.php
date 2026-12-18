<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ImageBlockData;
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
     * @param  Option<string>  $problem  why it cannot be saved; none when it can
     * @param  Option<string>  $preview  the fingerprint Save sends back; none while it cannot be saved
     */
    public function __construct(
        public readonly array $chosen,
        #[DataCollectionOf(ImageBlockData::class)]
        public readonly array $blocks,
        public readonly array $added,
        public readonly array $removed,
        public readonly Option $problem = new None(),
        public readonly Option $preview = new None(),
    ) {}
}
