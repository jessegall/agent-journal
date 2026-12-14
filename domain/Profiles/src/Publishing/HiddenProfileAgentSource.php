<?php

declare(strict_types=1);

namespace Domain\Profiles\Publishing;

use App\Engine\Publishing\Contracts\InternalAgentSource;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The agents on a hidden profile, which a part of the journal brings itself.
 */
final readonly class HiddenProfileAgentSource implements InternalAgentSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function internalActorIds(): array
    {
        $profiles = Profile::query()->hidden()->get();

        return $profiles->flatMap(static fn (Profile $profile): array => $profile->agentActorIds())->values()->all();
    }
}
