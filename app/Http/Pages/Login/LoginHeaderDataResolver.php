<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use Override;

/**
 * The setup frame's bar on the sign-in page: the journal's name and no stage dots.
 *
 * @implements PageResolver<SetupHeaderData>
 */
final readonly class LoginHeaderDataResolver implements PageResolver
{
    /**
     * A bar with the journal's name, outside the stages.
     */
    #[Override]
    public function resolve(): SetupHeaderData
    {
        return SetupHeaderData::from([
            'title' => __('core.pages.login.header.title'),
            'stage' => null,
            'stageCount' => 0,
        ]);
    }
}
