<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Dialogs;

use App\Engine\Options\Some;
use App\Http\Data\PublicationReviewData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Publishing\Contracts\PublicationReviewReader;
use App\Http\Requests\DialogRequest;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * What the agents of one profile would get differently, with Publish to them.
 */
final readonly class ProfileReviewDialog implements PageDialog
{
    public function __construct(private DialogRequest $request, private PublicationReviewReader $reviews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): PublicationReviewData
    {
        $profile = Profile::query()->findOrFail($this->request->recordId());

        return $this->reviews->review(new Some($profile->agentActorIds()));
    }
}
