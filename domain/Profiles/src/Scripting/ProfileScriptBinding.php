<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ScriptBinding;
use App\Engine\Records\RecordReference;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Scripts that belong to a profile: they run for the agents on it, and only its creator changes them.
 */
final readonly class ProfileScriptBinding implements ScriptBinding
{
    #[Override]
    public function recordType(): string
    {
        return new Profile()->getMorphClass();
    }

    #[Override]
    public function recordsOf(Actor $actor): array
    {
        $profiles = Profile::query()->forAgent($actor->getKey())->get()->values()->all();

        /** @var list<Profile> $profiles */

        return array_map(RecordReference::of(...), $profiles);
    }
}
