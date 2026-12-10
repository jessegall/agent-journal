<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Accounts\Data\AccountListData;
use App\Deprecated\Accounts\Data\AccountMonthCostData;
use App\Deprecated\Accounts\Data\AccountNoticeData;
use App\Deprecated\Accounts\Data\AccountNoticesData;
use App\Deprecated\Accounts\Data\AccountStartData;
use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Data\AccountThreadTokensData;
use App\Deprecated\Accounts\Data\AccountUsageData;
use App\Deprecated\Accounts\Data\AccountUsageWindowData;
use App\Deprecated\Accounts\Data\DriverMethodsData;
use App\Deprecated\Accounts\Data\EligibleAccountData;
use App\Deprecated\Accounts\Data\EligibleAccountsData;
use App\Deprecated\Accounts\Data\SignInAttemptData;
use App\Deprecated\Accounts\Data\SignInMethodData;
use App\Deprecated\Accounts\Data\SignInReceiptData;
use App\Deprecated\Accounts\Data\SignInReceiptInput;
use App\Deprecated\Accounts\Enums\AccountNoticeReason;
use App\Deprecated\Accounts\Enums\AccountStatus;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInReceiptStatus;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Enums\SignInType;
use App\Deprecated\Accounts\Enums\UsageWindowSlot;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Sessions\Enums\PolicyOriginType;

/**
 * The owner reads the saved Claude Code and Codex accounts under /accounts,
 * with choosing the one each driver starts with and renaming one.
 *
 * @deprecated
 */
final class AccountPageCatalogue implements NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('skills', 'Skills', 'accounts.skills', Icon::Skills, position: 55),
            NavigationItem::link('accounts', 'Accounts', 'accounts.accounts', Icon::Accounts, position: 60),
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
            AccountSummaryData::class,
            AccountStartData::class,
            AccountThreadTokensData::class,
            AccountUsageData::class,
            AccountUsageWindowData::class,
            DriverMethodsData::class,
            EligibleAccountData::class,
            EligibleAccountsData::class,
            SignInAttemptData::class,
            SignInMethodData::class,
            SignInReceiptData::class,
            SignInReceiptInput::class,
            AccountNoticeReason::class,
            AccountStatus::class,
            SignInMethod::class,
            SignInReceiptStatus::class,
            SignInStatus::class,
            SignInType::class,
            UsageWindowSlot::class,

            PolicyOriginType::class,
        ];
    }

    /**
     * The account pages under their own key, accounts, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Accounts', 'accounts');
    }
}
