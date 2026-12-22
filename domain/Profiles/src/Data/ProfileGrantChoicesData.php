<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A grant another part of the journal offers to profiles, with everything that can be chosen of it.
 */
#[TypeScript]
final class ProfileGrantChoicesData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<ProfileChoiceData>  $options
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $options,
    ) {}
}
