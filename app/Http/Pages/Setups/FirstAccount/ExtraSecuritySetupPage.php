<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's fourth stage: the offer of two-step sign-in, which the user may turn on now or later.
 */
#[TypeScript]
final class ExtraSecuritySetupPage extends SetupStepPageLayout
{
    public string $notNowLabel = 'Not now';

    /**
     * Where Not now goes: the last step.
     */
    #[Computed]
    public string $notNowHref {
        get => route('setup.done');
    }

    /**
     * Where Turn it on is sent.
     */
    #[Computed]
    public string $turnOnHref {
        get => route('setup.security.store');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/ExtraSecurity';
    }

    protected function title(): string
    {
        return 'Want extra security?';
    }

    protected function line(): string
    {
        return 'Two-step sign-in asks for a code from your phone each time you sign in. You can also turn it on later in Settings.';
    }

    protected function stage(): Option
    {
        return new Some(4);
    }

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Turn it on']));
    }
}
