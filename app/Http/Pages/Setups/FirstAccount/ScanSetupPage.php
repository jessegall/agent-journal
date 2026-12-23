<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Middleware\TwoStepSetupGuard;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\SetupScanRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Models\User;
use Laravel\Fortify\Fortify;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's fifth stage: the code to scan with an authenticator app, its key to type instead, and the field
 * for the six-digit code that turns two-step sign-in on.
 */
#[TypeScript]
#[Route('/setup/scan', 'setup.scan', ['auth', TwoStepSetupGuard::class, RecordSetupStep::class])]
#[PageRequest(SetupScanRequest::class)]
final class ScanSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Computed]
    public ClosureLazy|string $keyLine {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.scan.key_line'));
    }

    #[Computed]
    public ClosureLazy|string $codeLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.scan.code_label'));
    }

    #[Computed]
    public ClosureLazy|string $checkingLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.scan.checking_label'));
    }

    /**
     * The code to scan, as an SVG image.
     */
    #[Computed]
    public ClosureLazy|string $qrCodeSvg {
        get => Lazy::closure(fn (): string => $this->qrCodeOf($this->user()));
    }

    /**
     * The secret key in groups of four, to type into the app.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $keyGroups {
        get => Lazy::closure($this->keyGroups(...));
    }

    /**
     * Where the code is sent to turn two-step sign-in on.
     */
    #[Computed]
    public ClosureLazy|string $confirmHref {
        get => Lazy::closure(fn (): string => route('setup.scan.store'));
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Scan';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.scan.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.setups.first_account.scan.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.scan.primary.label')]));
    }

    /**
     * The signed-in user turning two-step sign-in on.
     */
    private function user(): User
    {
        return User::ofActor($this->current->actor());
    }

    /**
     * The code to scan for the user's secret.
     */
    private function qrCodeOf(User $user): string
    {
        return $user->twoFactorQrCodeSvg();
    }

    /**
     * The signed-in user's secret key in groups of four.
     *
     * @return list<string>
     */
    private function keyGroups(): array
    {
        $secret = $this->user()->two_factor_secret;
        $key = Fortify::currentEncrypter()->decrypt($secret);

        return str_split($key, 4);
    }
}
