<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\QrCodeDataResolver;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\TwoFactorKeyDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Turning on two-step sign-in: the code an authenticator app scans, the key for one that cannot, and the six-digit
 * code that proves the app is set up.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountScanPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Scan';

    public string $qrCodeLabel;

    public string $twoFactorKeyLine;

    public string $codeLabel;

    public string $refusedCode;

    public string $checkingLabel;

    public function __construct(
        #[DataResolver(QrCodeDataResolver::class)]
        public readonly ClosureLazy|string $qrCode,
        #[DataResolver(TwoFactorKeyDataResolver::class)]
        public readonly ClosureLazy|string $twoFactorKey,
    ) {
        $this->qrCodeLabel = 'QR code for your authenticator app';
        $this->twoFactorKeyLine = "Can't scan it? Type this key into the app:";
        $this->codeLabel = 'Code';
        $this->refusedCode = "That code didn't work. Try the newest one from the app.";
        $this->checkingLabel = 'Checking the code';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Scan this code with your phone';
    }

    protected function line(): string
    {
        return 'Use an authenticator app, then type the six-digit code it shows.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back');
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Turn on');
    }

    protected function stage(): int
    {
        return 4;
    }
}
