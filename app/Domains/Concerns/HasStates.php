<?php

declare(strict_types=1);

namespace App\Domains\Concerns;

use App\Domains\Bootstrap\Attributes\Rules\RequiresInterface;
use App\Domains\Bootstrappers\StatesBootstrapper;
use App\Domains\Contracts\DomainBootstrapper;
use App\Records\Contracts\StateProvider;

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
