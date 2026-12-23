<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\FirstAccountGuard;
use App\Http\Pages\Setups\Data\FirstAccountDraftData;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupNameRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's first stage: the first and last name of the user setting up the journal.
 */
#[TypeScript]
#[Route('/setup/name', 'setup.name', ['guest', FirstAccountGuard::class])]
#[PageRequest(SetupNameRequest::class)]
final class NameSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $firstNameLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.name.first_name_label'));
    }

    #[Computed]
    public ClosureLazy|string $lastNameLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.name.last_name_label'));
    }

    /**
     * The first name given before, when the user comes back to this step; none before it was given.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $firstName {
        get => DataResolver::lazyReadOf(fn (): Option => $this->draft()->firstName);
    }

    /**
     * The last name given before; none before it was given.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $lastName {
        get => DataResolver::lazyReadOf(fn (): Option => $this->draft()->lastName);
    }

    /**
     * Where the name is sent.
     */
    #[Computed]
    public ClosureLazy|string $saveHref {
        get => Lazy::closure(fn (): string => route('setup.name.store'));
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Name';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.name.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.name.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.name.primary.label')]));
    }

    /**
     * What the setup has been given so far.
     */
    private function draft(): FirstAccountDraftData
    {
        return FirstAccountDraftData::fromSession($this->request->session());
    }
}
