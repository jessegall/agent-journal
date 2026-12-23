<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\SetupRegistry;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupDoneRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Models\User;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's last step: the account exists, and the user goes on to connect a project.
 */
#[TypeScript]
#[Route('/setup/done', 'setup.done', ['auth', RecordSetupStep::class])]
#[PageRequest(SetupDoneRequest::class)]
final class DoneSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * Where Connect a project goes: the first stage of the welcome setup, or home while it is not offered.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => $this->welcomeHref());
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Done';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.done.title', ['first_name' => $this->firstName()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.done.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.done.primary.label')]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isCentred(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isFinished(): bool
    {
        return true;
    }

    /**
     * The first stage of the welcome setup; home while it is not offered.
     */
    private function welcomeHref(): string
    {
        $welcome = $this->setups->find(SetupRegistry::WELCOME);

        return $welcome->map(static fn (Setup $setup): string => $setup->hrefOf(1))->getOrElse(route('home'));
    }

    /**
     * The first name of the user who set up the journal.
     */
    private function firstName(): string
    {
        return User::ofActor($this->current->actor())->first_name;
    }
}
