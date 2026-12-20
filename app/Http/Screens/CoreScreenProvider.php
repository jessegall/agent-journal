<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Http\Pages\Login\AppCodeChallengePage;
use App\Http\Pages\Login\BackupCodeChallengePage;
use App\Http\Pages\Login\LoginPage;
use App\Http\Pages\Settings\DomainSettingsPage;
use App\Http\Pages\Settings\RequestLogEntryPage;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use App\Http\Pages\Settings\ServiceLogPage;
use App\Http\Pages\Settings\ServicesSettingsPage;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Pages\Settings\SystemLogEntryPage;
use App\Http\Pages\Settings\SystemLogSettingsPage;
use App\Http\Pages\Setups\FirstAccount\BackupCodesSetupPage;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use App\Http\Pages\Setups\FirstAccount\EmailSetupPage;
use App\Http\Pages\Setups\FirstAccount\ExtraSecuritySetupPage;
use App\Http\Pages\Setups\FirstAccount\NameSetupPage;
use App\Http\Pages\Setups\FirstAccount\PasswordSetupPage;
use App\Http\Pages\Setups\FirstAccount\ScanSetupPage;
use App\Http\Pages\Setups\FirstAccount\WelcomeSetupPage;
use App\Http\Screens\Contracts\ScreenProvider;
use Override;

/**
 * The journal's own pages, which belong to no domain. They open with or without a signed-in user, so each names the
 * middleware that checks it.
 */
final readonly class CoreScreenProvider implements ScreenProvider
{
    #[Override]
    public function screens(): array
    {
        return [
            LoginPage::class,
            AppCodeChallengePage::class,
            BackupCodeChallengePage::class,
            SettingsPage::class,
            SystemLogSettingsPage::class,
            SystemLogEntryPage::class,
            RequestLogSettingsPage::class,
            RequestLogEntryPage::class,
            ServicesSettingsPage::class,
            ServiceLogPage::class,
            DomainSettingsPage::class,
            WelcomeSetupPage::class,
            NameSetupPage::class,
            EmailSetupPage::class,
            PasswordSetupPage::class,
            ExtraSecuritySetupPage::class,
            ScanSetupPage::class,
            BackupCodesSetupPage::class,
            DoneSetupPage::class,
        ];
    }
}
