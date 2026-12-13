<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Setups;

use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Override;

/**
 * Connecting a project by cloning its GitHub repository.
 */
final readonly class GithubSetupOption implements SetupOption
{
    #[Override]
    public function option(): SetupOptionData
    {
        $href = route('setup.connect.github');

        return SetupOptionData::linkTo($href, 'github', Icon::Github, __('integrations.setups.github_option.option.title'), __('integrations.setups.github_option.option.line'));
    }
}
