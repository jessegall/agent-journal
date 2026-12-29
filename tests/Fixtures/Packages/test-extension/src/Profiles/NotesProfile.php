<?php

declare(strict_types=1);

namespace Domain\TestExtension\Profiles;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\NewProfile;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * A profile for agents that work with the notes, which may use what the agents of another profile may.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class NotesProfile implements NewProfile
{
    public function __construct(private ProfileContract $like) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('test_extension.profile.name', ['like' => $this->like->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function brief(): string
    {
        return __('test_extension.profile.brief', ['brief' => $this->like->brief]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function access(): ProfileAccessData
    {
        return $this->like->access;
    }
}
