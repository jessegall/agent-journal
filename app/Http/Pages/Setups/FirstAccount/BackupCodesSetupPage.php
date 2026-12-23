<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\BackupCodesGuard;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupCodesRequest;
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
 * The first account's sixth stage: the backup codes, each a way to sign in once without the phone.
 */
#[TypeScript]
#[Route('/setup/codes', 'setup.codes', ['auth', BackupCodesGuard::class, RecordSetupStep::class])]
#[PageRequest(SetupCodesRequest::class)]
final class BackupCodesSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Computed]
    public ClosureLazy|string $copyLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.backup_codes.copy_label'));
    }

    #[Computed]
    public ClosureLazy|string $copiedLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.backup_codes.copied_label'));
    }

    #[Computed]
    public ClosureLazy|string $downloadLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.backup_codes.download_label'));
    }

    #[Computed]
    public ClosureLazy|string $downloadName {
        get => Lazy::closure(static fn (): string => 'journal-backup-codes.txt');
    }

    /**
     * The user's backup codes.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $codes {
        get => Lazy::closure($this->codesOfUser(...));
    }

    /**
     * Where I've saved them goes: the last step.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => route('setup.done'));
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/BackupCodes';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.backup_codes.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.backup_codes.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from([
            'label' => __('core.pages.setups.first_account.backup_codes.primary.label'),
        ]));
    }

    /**
     * The signed-in user's backup codes.
     *
     * @return list<string>
     */
    private function codesOfUser(): array
    {
        $user = User::ofActor($this->current->actor());

        return array_values($user->recoveryCodes());
    }
}
