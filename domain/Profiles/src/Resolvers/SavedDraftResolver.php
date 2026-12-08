<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileKeySelection;
use Domain\Profiles\Models\ProfileDraft;
use PhpOption\Option;

/**
 * The profile's saved draft with its current revision; none before the first is saved.
 *
 * @extends AbstractResolver<Option<ProfileDraft>>
 */
final class SavedDraftResolver extends AbstractResolver
{
    /**
     * @param  ProfileDraftResolver<Option<ProfileDraft>>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('currentRevision'), Scoped(ProfileDraftResolver::OF_PROFILE)]
        private readonly ProfileDraftResolver $draft,

    ) {}

    /**
     * The resolver of the profile's saved draft.
     */
    public static function of(StartProfileKey $profile): self
    {
        $selection = new ProfileKeySelection($profile);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProfileDraft>
     */
    protected function resolveValue(): Option
    {
        return $this->draft->resolve();
    }
}
