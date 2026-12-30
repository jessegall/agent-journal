<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the form of a profile offers whatever the profile holds: everything it can allow, the words its brief can name,
 * where a change is sent and where its agents are listed.
 */
#[TypeScript]
final class ProfileOptionsData extends JournalData
{
    /**
     * @param  ProfileAccessChoicesData  $choices
     * @param  list<ProfileChoiceData>  $placeholders
     * @param  string  $updateHref
     * @param  string  $agentsHref
     */
    public function __construct(
        public readonly ProfileAccessChoicesData $choices,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $placeholders,
        public readonly string $updateHref,
        public readonly string $agentsHref,
    ) {}
}
