<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first step of the welcome setup: a greeting and the one way on.
 *
 * @deprecated
 */
#[TypeScript]
final class WelcomePage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Welcome';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Welcome to your journal';
    }

    protected function line(): string
    {
        return 'Connect a project to get started.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Connect a project', 'continue');
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
