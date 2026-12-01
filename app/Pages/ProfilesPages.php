<?php

declare(strict_types=1);

namespace App\Pages;

use App\Accounts\AccountOwnerCheck;
use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountMonthCostData;
use App\Accounts\Data\AccountNoticeData;
use App\Accounts\Data\AccountNoticesData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\AccountStartData;
use App\Accounts\Data\AccountThreadTokensData;
use App\Accounts\Data\AccountUsageData;
use App\Accounts\Data\AccountUsageWindowData;
use App\Accounts\Data\DriverMethodsData;
use App\Accounts\Data\EligibleAccountData;
use App\Accounts\Data\EligibleAccountsData;
use App\Accounts\Data\PendingAttemptCleanupData;
use App\Accounts\Data\SignInAttemptData;
use App\Accounts\Data\SignInMethodData;
use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Data\StartAccountsInput;
use App\Accounts\Enums\AccountCheckResult;
use App\Accounts\Enums\AccountNoticeReason;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Enums\CleanupProblem;
use App\Accounts\Enums\CleanupTarget;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInOutcome;
use App\Accounts\Enums\SignInReceiptStatus;
use App\Accounts\Enums\SignInRefusal;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Enums\SignInType;
use App\Accounts\Enums\UsageWindowSlot;
use App\Http\Loaders\Accounts\StartAccountsLoader;
use App\Http\Loaders\Profiles\SignInReceiptLoader;
use App\Navigation\Contracts\LoaderProvider;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\Loader;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Profiles\Data\ScriptDiagnostic;
use App\Profiles\Data\SignInReceiptInput;
use App\Profiles\Enums\AuthorizationType;
use App\Profiles\Enums\CommandDirectory;
use App\Profiles\Enums\InstancePolicy;
use App\Profiles\Enums\PolicyOriginType;
use App\Profiles\Enums\ProfileChangeType;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Profiles declares, for the owner alone, under /accounts: the saved Claude Code and Codex accounts,
 * with choosing the one each driver starts with and renaming one.
 */
final class ProfilesPages implements LoaderProvider, NavigationProvider, TypeProvider
{
    public function loaders(): array
    {
        return [
            Loader::make('sign-in-receipt', SignInReceiptLoader::class)->visibleWhen(AccountOwnerCheck::class),
            Loader::make('start-accounts', StartAccountsLoader::class)->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('profiles', 'Profiles', 'accounts.profiles', Icon::Profiles, position: 50)
                ->visibleWhen(AccountOwnerCheck::class),
            NavigationItem::link('skills', 'Skills', 'accounts.skills', Icon::Skills, position: 55)
                ->visibleWhen(AccountOwnerCheck::class),
            NavigationItem::link('accounts', 'Accounts', 'accounts.accounts', Icon::Accounts, position: 60)
                ->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the accounts module.
     */
    public function types(): array
    {
        return [
            AccountListData::class,
            AccountMonthCostData::class,
            AccountNoticeData::class,
            AccountNoticesData::class,
            AccountRowData::class,
            AccountStartData::class,
            AccountThreadTokensData::class,
            AccountUsageData::class,
            AccountUsageWindowData::class,
            DriverMethodsData::class,
            EligibleAccountData::class,
            EligibleAccountsData::class,
            PendingAttemptCleanupData::class,
            SignInAttemptData::class,
            SignInMethodData::class,
            SignInReceiptData::class,
            SignInReceiptInput::class,
            StartAccountsInput::class,
            ScriptDiagnostic::class,
            AccountCheckResult::class,
            AccountNoticeReason::class,
            AccountStatus::class,
            AuthorizationType::class,
            CleanupProblem::class,
            CleanupTarget::class,
            CommandDirectory::class,
            InstancePolicy::class,
            PolicyOriginType::class,
            ProfileChangeType::class,
            SignInMethod::class,
            SignInOutcome::class,
            SignInReceiptStatus::class,
            SignInRefusal::class,
            SignInStatus::class,
            SignInType::class,
            UsageWindowSlot::class,
        ];
    }

    /**
     * The account pages under their own key, accounts, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Accounts', 'profiles');
    }
}
