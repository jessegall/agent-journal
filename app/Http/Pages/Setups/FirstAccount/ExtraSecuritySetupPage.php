<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupSecurityRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's fourth stage: the offer of two-step sign-in, which the user may turn on now or later.
 */
#[TypeScript]
#[Route('/setup/security', 'setup.security', ['auth', RecordSetupStep::class])]
#[PageRequest(SetupSecurityRequest::class)]
final class ExtraSecuritySetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $notNowLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.extra_security.not_now_label'));
    }

    /**
     * Where Not now goes: the last step.
     */
    #[Computed]
    public ClosureLazy|string $notNowHref {
        get => Lazy::closure(fn (): string => route('setup.done'));
    }

    /**
     * Where Turn it on is sent.
     */
    #[Computed]
    public ClosureLazy|string $turnOnHref {
        get => Lazy::closure(fn (): string => route('setup.security.store'));
    }

    #[Override]
    public function component(): string
    {
        return 'setups/ExtraSecurity';
    }

    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.extra_security.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.extra_security.line');
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from([
            'label' => __('core.pages.setups.first_account.extra_security.primary.label'),
        ]));
    }
}
