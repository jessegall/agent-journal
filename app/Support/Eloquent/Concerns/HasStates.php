<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Records\Contracts\StateProvider;
use App\Support\Bootstrap\Attributes\Rules\RequiresInterface;
use App\Support\Bootstrappers\StatesBootstrapper;
use App\Support\Contracts\Domains\DomainBootstrapper;

/**
 * Boots the agent states a domain declares through its capability interface.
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
