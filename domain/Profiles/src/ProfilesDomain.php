<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Domains\Domain;
use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Data\ProfileRunData;
use Domain\Profiles\Data\ProfileScriptData;
use App\Profiles\Enums\ProfileRunStatus;
use App\Records\Contracts\TypeProvider;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Scripts\ScriptsDomain;

/** The reviewed profiles an owner can use to configure agents. */
final class ProfilesDomain extends Domain implements PolicyProvider, TypeProvider
{
    public function description(): string
    {
        return 'Agent profiles and their revisions';
    }

    public function requires(): array
    {
        return [ScriptsDomain::class];
    }

    public function types(): array
    {
        return [
            ProfileDraftData::class,
            ProfileLanguageData::class,
            ProfileRunData::class,
            ProfileScriptData::class,
            ProfileRunStatus::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(ProfilePolicy::class, [
                ...ProfilePolicy::EDITOR_ACCESSES,
                ...ProfilePolicy::OWNER_ACCESSES,
            ]),
        ];
    }
}
