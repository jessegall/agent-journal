<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Options\Some;
use App\Http\Data\PublicationReviewData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Publishing\Contracts\PublicationReviewReader;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Override;

/**
 * What each agent of one profile would get differently.
 *
 * @implements PageResolver<PublicationReviewData>
 */
final readonly class ProfileReviewResolver implements PageResolver
{
    public function __construct(private ProfileRequest $request, private PublicationReviewReader $reviews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PublicationReviewData
    {
        $profile = $this->request->record();
        $actorIds = $profile->agentActorIds();

        return $this->reviews->review(new Some($actorIds));
    }
}
