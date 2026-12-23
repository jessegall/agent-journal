<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\FirstAccountGuard;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The greeting of a journal without an account, which starts the first account's setup.
 */
#[TypeScript]
#[Route('/setup', 'setup', ['guest', FirstAccountGuard::class])]
#[PageRequest(SetupRequest::class)]
final class WelcomeSetupPage extends SetupStepPageLayout
{
    /**
     * Where Get started goes: the name step.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => route('setup.name'));
    }

    #[Override]
    public function component(): string
    {
        return 'setups/Welcome';
    }

    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.welcome.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.welcome.line');
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from([
            'label' => __('core.pages.setups.first_account.welcome.primary.label'),
        ]));
    }

    #[Override]
    protected function isCentred(): bool
    {
        return true;
    }
}
