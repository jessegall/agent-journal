<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Http\Pages\Login\AppCodeChallengePage;
use App\Http\Pages\Login\BackupCodeChallengePage;
use App\Http\Pages\Login\LoginPage;
use App\Http\Pages\Settings\InstructionsSettingsPage;
use App\Http\Pages\Settings\MemorySettingsPage;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use App\Http\Pages\Settings\ServicesSettingsPage;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Pages\Settings\SetupsIndexPage;
use App\Http\Pages\Settings\SkillsSettingsPage;
use App\Http\Pages\Settings\StorageSettingsPage;
use App\Http\Pages\Settings\UpdatesSettingsPage;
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
 * The journal's own pages, which no domain owns. They open with or without a signed-in user, so each names the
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
            MemorySettingsPage::class,
            SkillsSettingsPage::class,
            InstructionsSettingsPage::class,
            StorageSettingsPage::class,
            UpdatesSettingsPage::class,
            RequestLogSettingsPage::class,
            ServicesSettingsPage::class,
            SetupsIndexPage::class,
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
