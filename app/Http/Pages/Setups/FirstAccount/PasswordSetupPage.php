<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\FirstAccountGuard;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupPasswordRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's third stage: the password, which creates the account and signs the user in.
 */
#[TypeScript]
#[Route('/setup/password', 'setup.password', ['guest', FirstAccountGuard::class])]
#[PageRequest(SetupPasswordRequest::class)]
final class PasswordSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $passwordLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.password.password_label'));
    }

    #[Computed]
    public ClosureLazy|string $passwordHint {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.password.password_hint'));
    }

    #[Computed]
    public ClosureLazy|string $creatingLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.password.creating_label'));
    }

    /**
     * Where the password is sent to create the account.
     */
    #[Computed]
    public ClosureLazy|string $createHref {
        get => Lazy::closure(fn (): string => route('setup.store'));
    }

    #[Override]
    public function component(): string
    {
        return 'setups/Password';
    }

    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.password.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.password.line');
    }

    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from([
            'label' => __('core.pages.setups.first_account.password.primary.label'),
        ]));
    }
}
