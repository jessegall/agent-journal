<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Records\Models\GlobalGroup;
use App\Resolvers\Records\GlobalGroupResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(GlobalGroup::class, new PredicateScope('journal'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::HostControl, 'number install')]

/**
 * Creates the journal's global number group unless it exists.
 */
final readonly class InstallNumbersHandler implements CommandHandler
{
    /**
     * @param  GlobalGroupResolver<Option<GlobalGroup>>  $group
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private GlobalGroupResolver $group,

    ) {}

    public function handle(InstallNumbersCommand $command): void
    {
        if ($this->group->exists()) {
            return;
        }

        GlobalGroup::create();
    }
}
