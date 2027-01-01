<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image a profile's agents start on, as a pick of the named images: the one picked, blank for the bare agent image,
 * every image to pick, and where images are made.
 */
#[TypeScript]
final class ProfileImageData extends JournalData
{
    /**
     * @param  string  $value
     * @param  list<ProfileImageChoiceData>  $options
     * @param  string  $imagesHref
     * @param  Option<string>  $search  the words the images were looked for with
     */
    public function __construct(
        public readonly string $value,
        #[DataCollectionOf(ProfileImageChoiceData::class)]
        public readonly array $options,
        public readonly string $imagesHref,
        public readonly Option $search = new None(),
    ) {}
}
