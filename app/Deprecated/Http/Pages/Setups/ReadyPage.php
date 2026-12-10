<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setup's last step: the owner finishes the setup here.
 *
 * @deprecated
 */
#[TypeScript]
final class ReadyPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Ready';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return "You're ready";
    }

    protected function line(): string
    {
        return 'You can add more projects anytime from Projects.';
    }

    /**
     * Finishing is the page's own post, so the button makes no choice.
     */
    protected function primary(): SetupActionData
    {
        return new SetupActionData('Finish setup');
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
