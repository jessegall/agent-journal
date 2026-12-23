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
use App\Http\Requests\SetupEmailRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's second stage: the email the user signs in with.
 */
#[TypeScript]
#[Route('/setup/email', 'setup.email', ['guest', FirstAccountGuard::class])]
#[PageRequest(SetupEmailRequest::class)]
final class EmailSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $emailLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.email.email_label'));
    }

    /**
     * The email given before, when the user comes back to this step; none before it was given.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $email {
        get => DataResolver::lazyReadOf(fn (): Option => $this->draft()->email);
    }

    /**
     * Where the email is sent.
     */
    #[Computed]
    public ClosureLazy|string $saveHref {
        get => Lazy::closure(fn (): string => route('setup.email.store'));
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Email';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->draft()->firstName
            ->map(self::titleWithName(...))
            ->getOrCall(self::titleWithoutName(...));
    }

    /**
     * The step's title that greets the user by the first name.
     */
    private static function titleWithName(string $firstName): string
    {
        return __('core.pages.setups.first_account.email.title', ['first_name' => $firstName]);
    }

    /**
     * The step's title when no first name was given yet.
     */
    private static function titleWithoutName(): string
    {
        return __('core.pages.setups.first_account.email.title_without_name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.email.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.email.primary.label')]));
    }

    /**
     * What the setup has been given so far.
     */
    private function draft(): FirstAccountDraftData
    {
        return FirstAccountDraftData::fromSession($this->request->session());
    }
}
