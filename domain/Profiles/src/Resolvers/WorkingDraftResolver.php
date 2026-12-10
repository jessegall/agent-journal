<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileKeySelection;
use Domain\Profiles\Models\ProfileDraft;
use PhpOption\Option;

/**
 * The profile's draft, or an empty one at revision 0 when nobody saved one yet.
 *
 * @extends AbstractResolver<ProfileDraft>
 *
 * @deprecated
 */
final class WorkingDraftResolver extends AbstractResolver
{
    /**
     * @param  ProfileDraftResolver<Option<ProfileDraft>>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('currentRevision')]
        private readonly ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private readonly StartProfileKey $profile,

    ) {}

    /**
     * The resolver of the profile's working draft.
     */
    public static function of(StartProfileKey $profile): self
    {
        $selection = new ProfileKeySelection($profile);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['profile' => $profile]);
    }

    protected function resolveValue(): ProfileDraft
    {
        return $this->draft->ofProfile($this->profile)->resolve()->getOrCall($this->emptyDraft(...));
    }

    private function emptyDraft(): ProfileDraft
    {
        return ProfileDraft::emptyFor($this->profile);
    }
}
