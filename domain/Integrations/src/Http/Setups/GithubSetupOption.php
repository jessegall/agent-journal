<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Setups;

use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * Connecting a project by cloning its GitHub repository.
 */
final readonly class GithubSetupOption implements SetupOption
{
    public function option(): SetupOptionData
    {
        $href = route('setup.connect.github');

        return SetupOptionData::linkTo($href, 'github', Icon::Github, 'GitHub repository', 'Cloned to this machine.');
    }
}
