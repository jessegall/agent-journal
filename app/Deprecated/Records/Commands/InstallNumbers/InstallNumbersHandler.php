<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\InstallNumbers;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Records\Models\GlobalGroup;
use App\Deprecated\Resolvers\Records\GlobalGroupResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Records\Commands\InstallNumbers\InstallNumbersCommand;

/**
 * Creates the journal's global number group unless it exists.
 *
 * @deprecated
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
        if ($this->group->journal()->exists()) {
            return;
        }

        GlobalGroup::create();
    }
}
