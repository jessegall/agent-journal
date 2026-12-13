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
    private const string TITLE = 'Welcome back';

    private const string LINE = 'Sign in to continue.';

    private const string PRIMARY_LABEL = 'Sign in';

    /**
     * A form step with one primary button and no way back or cards.
     */
    #[Override]
    public function resolve(): SetupStepLayoutData
    {
        return SetupStepLayoutData::from([
            'title' => self::TITLE,
            'line' => self::LINE,
            'primary' => [
                'label' => self::PRIMARY_LABEL,
            ],
            'options' => [],
            'isCentred' => false,
            'isWide' => false,
        ]);
    }
}
