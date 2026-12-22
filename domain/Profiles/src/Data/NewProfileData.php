<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of a new profile starts with and offers: the number it gets, what its agents run on, start in and may
 * use, the placeholders of its brief, and where it is made.
 */
#[TypeScript]
final class NewProfileData extends JournalData
{
    /**
     * @param  string  $meta
     * @param  ProfileAgentData  $agent
     * @param  ProfileImageData  $image
     * @param  ProfileAccessData  $access
     * @param  ProfileAccessChoicesData  $choices
     * @param  list<ProfileChoiceData>  $placeholders
     * @param  string  $createHref
     */
    public function __construct(
        public readonly string $meta,
        public readonly ProfileAgentData $agent,
        public readonly ProfileImageData $image,
        public readonly ProfileAccessData $access,
        public readonly ProfileAccessChoicesData $choices,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $placeholders,
        public readonly string $createHref,
    ) {}
}
