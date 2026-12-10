<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Concerns;

use App\Deprecated\Domains\Bootstrap\Attributes\Rules\RequiresInterface;
use App\Deprecated\Domains\Bootstrappers\StatesBootstrapper;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Records\Contracts\StateProvider;

/**
 * Boots the agent states a domain declares through its capability interface.
 *
 * @deprecated
 */
#[RequiresInterface(StateProvider::class)]
trait HasStates
{
    /**
     * @return list<class-string<DomainBootstrapper>>
     */
    protected function bootstrappersHasStates(): array
    {
        return [StatesBootstrapper::class];
    }
}
