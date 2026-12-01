<?php

declare(strict_types=1);

namespace App\Pages;

use App\Accounts\AccountOwnerCheck;
use App\Navigation\Contracts\LoaderProvider;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Profiles\Data\ScriptDiagnostic;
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
            ScriptDiagnostic::class,
            AuthorizationType::class,
            CommandDirectory::class,
            InstancePolicy::class,
            PolicyOriginType::class,
            ProfileChangeType::class,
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
