<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Http\Pages\Attributes\Resolver;
use App\Profiles\Resolvers\ProfileRowsResolver;
use App\Profiles\Resolvers\ShownProfileResolver;
use App\Profiles\Resolvers\ShownProfileSkillsResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page: the first hundred profiles, and the one its address names read beside them.
 */
#[TypeScript]
final class ProfilesPage extends Data
{
    /**
     * @param  list<ProfileRow>  $profiles
     */
    public function __construct(
        #[DataCollectionOf(ProfileRow::class), Resolver(ProfileRowsResolver::class)]
        public readonly array $profiles,
        #[Resolver(ShownProfileResolver::class)]
        public readonly ProfileDetail|null $shown,
        #[Resolver(ShownProfileSkillsResolver::class)]
        public readonly ProfileSkills|Optional $skills,
    ) {}
}
