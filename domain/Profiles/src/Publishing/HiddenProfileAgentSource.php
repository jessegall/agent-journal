<?php

declare(strict_types=1);

namespace Domain\Profiles\Publishing;

use App\Engine\Publishing\Contracts\InternalAgentSource;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Collection;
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
        $profiles = Profile::query()->hidden()->get()->load('agents');

        return $profiles->flatMap(static fn (Profile $profile): Collection => $profile->agents->pluck('actor_id'))
            ->values()
            ->all();
    }
}
