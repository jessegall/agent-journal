<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Override;

/**
 * The setup frame's configuration on the sign-in page: its title, its line and the Sign in button.
 *
 * @implements PageResolver<SetupStepLayoutData>
 */
final readonly class LoginLayoutDataResolver implements PageResolver
{
    /**
     * A form step with one primary button and no way back or cards.
     */
    #[Override]
    public function resolve(): SetupStepLayoutData
    {
        return SetupStepLayoutData::from([
            'title' => __('core.pages.login.title'),
            'line' => __('core.pages.login.line'),
            'primary' => [
                'label' => __('core.pages.login.primary_label'),
            ],
            'options' => [],
            'isCentred' => false,
            'isWide' => false,
            'isFinished' => false,
        ]);
    }
}
