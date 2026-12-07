<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use Domain\Scripts\Policies\ScriptTemplatePolicy;

/** The script language, its editor, and the execution and rehearsal of scripts. */
final class ScriptsDomain extends Domain implements NavigationProvider, PolicyProvider
{
    public function description(): string
    {
        return 'Scripts that respond to journal events and driver hooks';
    }

    public function requires(): array
    {
        return [];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('library', 'Scripts', 'scripts.templates', Icon::File, position: 52)
                ->visibleWhen(AccountOwnerCheck::class),
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                ScriptTemplatePolicy::class,
                [AccessType::Create, AccessType::Edit, AccessType::Delete],
            ),
        ];
    }
}
