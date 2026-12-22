<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image a profile's agents start on, as a pick of the named images: the one picked, blank for the bare agent image,
 * every image to pick, the build state of the one picked, and where images are made.
 */
#[TypeScript]
final class ProfileImageData extends JournalData
{
    /**
     * @param  string  $value
     * @param  list<ProfileChoiceData>  $options
     * @param  string  $imagesHref
     * @param  Option<ReaderStateData>  $state
     */
    public function __construct(
        public readonly string $value,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $options,
        public readonly string $imagesHref,
        public readonly Option $state = new None(),
    ) {}
}
