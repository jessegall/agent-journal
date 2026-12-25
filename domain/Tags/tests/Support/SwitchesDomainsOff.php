<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;

/**
 * Runs the journal without one of its domains.
 */
trait SwitchesDomainsOff
{
    /**
     * Leaves the domain out from here on.
     *
     * @param  class-string<Domain>  $domain
     */
    private function switchOff(string $domain): void
    {
        $domains = array_diff(config('journal.domains'), [$domain]);

        config(['journal.domains' => array_values($domains)]);

        $this->restartDomains();

        $this->app->forgetInstance(CommandBus::class);
    }
}
