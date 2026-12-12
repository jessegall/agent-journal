<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Contracts;

/**
 * A domain that offers ways to connect a project in the setup.
 */
interface SetupOptionProvider
{
    /**
     * The ways to connect a project the domain offers, in order.
     *
     * @return list<class-string<SetupOption>>
     */
    public function setupOptions(): array;
}
