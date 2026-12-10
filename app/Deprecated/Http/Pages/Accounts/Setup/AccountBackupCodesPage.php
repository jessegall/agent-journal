<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\CodesDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The backup codes of the two-step sign-in just turned on, to copy or download before going on.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountBackupCodesPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/BackupCodes';

    public string $codesLabel;

    public string $copyLabel;

    public string $downloadLabel;

    public string $fileName;

    /**
     * @param  list<string>  $codes
     */
    public function __construct(
        #[DataResolver(CodesDataResolver::class)]
        public readonly ClosureLazy|array $codes,
    ) {
        $this->codesLabel = 'Backup codes';
        $this->copyLabel = 'Copy';
        $this->downloadLabel = 'Download';
        $this->fileName = 'journal-backup-codes.txt';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Save your backup codes';
    }

    protected function line(): string
    {
        return 'If you lose your phone, each code lets you sign in once.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData("I've saved them");
    }

    protected function stage(): int
    {
        return 4;
    }
}
