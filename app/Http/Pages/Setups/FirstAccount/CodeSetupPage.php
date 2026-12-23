<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\FirstAccountGuard;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupCodeRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Requests from whoever opens a new journal on a server the code the installer showed, so no stranger makes the first
 * account.
 */
#[TypeScript]
#[Route('/setup/code', 'setup.code', ['guest', FirstAccountGuard::class])]
#[PageRequest(SetupCodeRequest::class)]
final class CodeSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $codeLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.code.code_label'));
    }

    #[Computed]
    public ClosureLazy|string $codeHint {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.code.code_hint'));
    }

    /**
     * Where the code is sent.
     */
    #[Computed]
    public ClosureLazy|string $saveHref {
        get => Lazy::closure(fn (): string => route('setup.code.store'));
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Code';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.code.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.code.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.code.primary.label')]));
    }
}
